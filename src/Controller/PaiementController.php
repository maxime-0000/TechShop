<?php

namespace App\Controller;

use App\Entity\Paiement;
use App\Entity\Utilisateur;
use App\Service\PaiementService;
use App\Service\StripeCheckout;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Stripe\Exception\ApiConnectionException;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\AuthenticationException;
use Stripe\Exception\InvalidRequestException;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class PaiementController extends AbstractController
{
    #[Route('/panier/acheter', name: 'panier_acheter', methods: ['POST'])]
    #[Route('/panier/acheter/{id}', name: 'panier_acheter_produit', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    #[IsCsrfTokenValid('panier', tokenKey: '_token')]
    public function acheter(Request $request, #[CurrentUser] Utilisateur $client, PaiementService $service, LoggerInterface $logger, ?int $id = null): Response
    {
        $panier = $request->getSession();
        try {
            $session = $service->ouvrir($client, $panier->get('panier', []), $id);
            $panier->set('checkout', $session->id);

            return $this->redirect($session->url, 303);
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        } catch (ApiErrorException $e) {
            // Le texte brut de Stripe peut contenir des identifiants ou des données client.
            $errno = $e instanceof ApiConnectionException && preg_match('/\[errno (\d+)\]/', $e->getMessage(), $matches)
                ? (int) $matches[1] : null;
            $param = $e instanceof InvalidRequestException ? $e->getStripeParam() : null;
            $logger->error('Échec de création de Stripe Checkout', [
                'type' => $e::class, 'http' => $e->getHttpStatus(), 'curl' => $errno,
                'code' => $e->getStripeCode(), 'param' => $param, 'request_id' => $e->getRequestId(),
            ]);
            $raison = match (true) {
                60 === $errno => 'PHP ne parvient pas à vérifier le certificat de Stripe (cURL 60).',
                77 === $errno => 'PHP ne peut pas lire le fichier de certificats (cURL 77).',
                6 === $errno => 'Le serveur ne parvient pas à résoudre le nom api.stripe.com (cURL 6).',
                $e instanceof ApiConnectionException => 'Connexion à Stripe impossible'.($errno ? " (cURL $errno)" : '').'.',
                $e instanceof AuthenticationException => 'Stripe a refusé la clé de test.',
                403 === $e->getHttpStatus() => 'Stripe a refusé l’accès à Checkout.',
                'customer_email' === $param => 'Stripe a refusé l’adresse e-mail du compte.',
                default => 'Création de la session Stripe impossible.',
            };
            $this->addFlash('danger', $raison.' Votre panier est conservé.');
        }

        return $this->redirectToRoute('panier', [], 303);
    }

    #[Route('/paiement/retour', name: 'paiement_retour', methods: ['GET'])]
    #[Route('/paiement/reprendre', name: 'paiement_reprendre', methods: ['POST'])]
    #[Route('/paiement/annuler', name: 'paiement_annuler', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    #[IsCsrfTokenValid('panier', tokenKey: '_token', methods: ['POST'])]
    public function retour(
        #[MapQueryParameter(name: 'session_id')] string $reference,
        #[CurrentUser] Utilisateur $client,
        Request $request,
        EntityManagerInterface $em,
        StripeCheckout $stripe,
        PaiementService $service,
    ): Response {
        $paiement = $em->find(Paiement::class, $reference);
        if (!$paiement || $paiement->utilisateur !== $client) {
            throw $this->createNotFoundException();
        }

        try {
            if ('en_attente' === $paiement->statut) {
                $session = 'paiement_annuler' === $request->attributes->get('_route')
                    ? $stripe->annuler($reference)
                    : $stripe->consulter($reference);
                if ('open' === $session->status && 'paiement_reprendre' === $request->attributes->get('_route')) {
                    return $this->redirect($session->url, 303);
                }
                $service->synchroniser($session);
            }
            if ('expire' === $paiement->statut) {
                $this->addFlash('info', 'Paiement annulé ou expiré. Votre panier est conservé.');
            } elseif ('paye' !== $paiement->statut) {
                $this->addFlash('info', 'Paiement en attente de confirmation.');
            } elseif ($request->getSession()->get('checkout') !== $reference) {
                $this->addFlash('success', 'Paiement de test déjà confirmé.');
            }
        } catch (ApiErrorException|\DomainException) {
            $this->addFlash('warning', 'Confirmation indisponible. Vérifiez le paiement en cours avant de réessayer.');
        }

        return $this->redirectToRoute('panier', [], 303);
    }

    #[Route('/stripe/webhook', name: 'stripe_webhook', methods: ['POST'])]
    public function webhook(Request $request, PaiementService $service, #[Autowire(env: 'STRIPE_WEBHOOK_SECRET')] string $secret): Response
    {
        if (!str_starts_with($secret, 'whsec_')) {
            return new Response('', 503);
        }
        try {
            $event = Webhook::constructEvent($request->getContent(), $request->headers->get('Stripe-Signature', ''), $secret);
        } catch (\UnexpectedValueException|SignatureVerificationException) {
            return new Response('', 400);
        }

        if (in_array($event->type, ['checkout.session.completed', 'checkout.session.expired', 'checkout.session.async_payment_succeeded'], true)) {
            $service->synchroniser($event->data->object);
        }

        return new Response('', 204);
    }
}
