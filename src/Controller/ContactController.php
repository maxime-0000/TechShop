<?php
namespace App\Controller;

use App\Dto\ContactMessage;
use App\Entity\Utilisateur;
use App\Form\ContactFormType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Psr\Log\LoggerInterface;
use Symfony\Component\Routing\Attribute\Route;

class ContactController extends AbstractController
{
    #[Route('/contact', name: 'contact')]
    public function index(
        Request $request,
        MailerInterface $mailer,
        LoggerInterface $logger,
        #[Autowire('%env(MAILER_DSN)%')] string $mailerDsn,
    ): Response
    {
        $type = $request->query->getString('type', 'probleme');
        if (!in_array($type, ['probleme', 'avis'], true)) {
            $type = 'probleme';
        }
        $avisClient = $type === 'avis';

        $message = new ContactMessage();
        if ($avisClient) {
            $message->setProbleme('Avis client');
        }
        $utilisateur = $this->getUser();
        $estConnecte = $utilisateur instanceof Utilisateur;

        if ($estConnecte) {
            $message->setEmail($utilisateur->getEmail());
        }

        $form = $this->createForm(ContactFormType::class, $message, [
            'email_readonly' => $estConnecte,
            'avis_client' => $avisClient,
            'action' => $this->generateUrl('contact', ['type' => $type]),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (parse_url($mailerDsn, PHP_URL_SCHEME) === 'null') {
                $this->addFlash('error', 'Le service d’envoi des e-mails n’est pas encore configuré. Votre message n’a pas été envoyé.');
            } else {
                $produit = $message->getProduit();
                $motif = $avisClient ? 'Avis client' : $message->getProbleme();
                $note = $avisClient ? sprintf("Note : %d/5\n", $message->getNote()) : '';
                $email = (new Email())
                    ->from('techshop@chartres.sportludique.fr')
                    ->to('techshop@chartres.sportludique.fr')
                    ->replyTo($message->getEmail())
                    ->subject('[TechShop] ' . $motif)
                    ->text(sprintf(
                        "Nouvelle demande depuis le formulaire de contact TechShop\n\nAdresse e-mail : %s\nProduit concerné : %s\nMotif : %s\n%s\nDescription :\n%s\n",
                        $message->getEmail(),
                        $produit?->getNom() ?? 'Aucun produit précisé',
                        $motif,
                        $note,
                        $message->getDescription(),
                    ));

                try {
                    $mailer->send($email);
                } catch (TransportExceptionInterface $exception) {
                    $logger->error('Échec de l’envoi du formulaire de contact.', [
                        'exception' => $exception,
                    ]);
                    $this->addFlash('error', 'L’envoi du message a échoué. Veuillez réessayer plus tard.');

                    return $this->render('contact.html.twig', [
                        'contactForm' => $form,
                        'type' => $type,
                    ]);
                }

                $this->addFlash('success', 'Votre message a bien été envoyé à notre équipe.');

                return $this->redirectToRoute('contact', ['type' => $type]);
            }
        }

        return $this->render('contact.html.twig', [
            'contactForm' => $form,
            'type' => $type,
        ]);
    }
}
