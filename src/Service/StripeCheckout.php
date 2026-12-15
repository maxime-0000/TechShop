<?php

namespace App\Service;

use Stripe\Checkout\Session;
use Stripe\StripeClient;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class StripeCheckout
{
    public function __construct(
        private readonly StripeClient $stripe,
        private readonly UrlGeneratorInterface $urls,
        #[Autowire(env: 'STRIPE_WEBHOOK_SECRET')]
        private readonly string $secret,
    ) {
    }

    private function verifierConfiguration(): void
    {
        if (!str_starts_with((string) $this->stripe->getApiKey(), 'sk_test_') || !str_starts_with($this->secret, 'whsec_')) {
            throw new \DomainException('Le paiement Stripe de test est en attente de configuration.');
        }
    }

    public function ouvrir(array $lignes, string $email): Session
    {
        $this->verifierConfiguration();

        return $this->stripe->checkout->sessions->create([
            'mode' => 'payment',
            'allowed_payment_method_types' => ['card'],
            'customer_email' => $email,
            'line_items' => $lignes,
            'expires_at' => time() + 1860,
            'success_url' => $this->urls->generate('paiement_retour', [], UrlGeneratorInterface::ABSOLUTE_URL).'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $this->urls->generate('panier', [], UrlGeneratorInterface::ABSOLUTE_URL),
        ]);
    }

    public function consulter(string $id): Session
    {
        $this->verifierConfiguration();

        return $this->stripe->checkout->sessions->retrieve($id);
    }

    public function annuler(string $id): Session
    {
        $this->verifierConfiguration();

        return $this->stripe->checkout->sessions->expire($id);
    }
}
