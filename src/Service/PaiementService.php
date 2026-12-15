<?php

namespace App\Service;

use App\Entity\Paiement;
use App\Entity\Produit;
use App\Entity\Utilisateur;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Stripe\Checkout\Session;

final readonly class PaiementService
{
    public function __construct(private EntityManagerInterface $em, private StripeCheckout $stripe)
    {
    }

    public function ouvrir(Utilisateur $client, array $panier, ?int $id): Session
    {
        if (!$panier || (null !== $id && !in_array($id, $panier, true))) {
            throw new \DomainException('Aucun article à payer pour cette sélection.');
        }

        $quantites = array_count_values(null === $id ? $panier : [$id]);
        ksort($quantites);

        return $this->em->wrapInTransaction(function () use ($client, $quantites) {
            $this->em->lock($client, LockMode::PESSIMISTIC_WRITE);
            $produits = $this->verrouiller($quantites);
            $reserves = [];
            foreach ($this->em->getRepository(Paiement::class)->findBy(['statut' => 'en_attente']) as $autre) {
                if ($autre->utilisateur === $client) {
                    throw new \DomainException('Reprenez ou annulez le paiement en cours avant de continuer.');
                }
                foreach ($autre->quantites as $id => $nombre) {
                    $reserves[$id] = ($reserves[$id] ?? 0) + $nombre;
                }
            }

            $total = 0;
            $lignes = [];
            foreach ($quantites as $id => $nombre) {
                $produit = $produits[$id];
                if ($produit->getQuantite() < $nombre + ($reserves[$id] ?? 0)) {
                    throw new \DomainException('Stock insuffisant pour '.$produit->getNom().'.');
                }
                $prix = self::centimes($produit->getPrix());
                if ($prix <= 0) {
                    throw new \DomainException('Prix indisponible pour '.$produit->getNom().'.');
                }
                $total += $prix * $nombre;
                $lignes[] = [
                    'quantity' => $nombre,
                    'price_data' => [
                        'currency' => 'eur',
                        'unit_amount' => $prix,
                        'product_data' => ['name' => $produit->getNom()],
                    ],
                ];
            }

            $session = $this->stripe->ouvrir($lignes, $client->getUserIdentifier());
            $this->em->persist(new Paiement($session->id, $client, $quantites, $total));

            return $session;
        });
    }

    public static function centimes(string $prix): int
    {
        if (!preg_match('/^\d+(?:\.\d{1,2})?$/D', $prix)) {
            return 0;
        }
        [$euros, $fraction] = explode('.', $prix.'.');

        return 100 * (int) $euros + (int) str_pad($fraction, 2, '0');
    }

    private function verrouiller(array $quantites): array
    {
        ksort($quantites);
        $produits = [];
        foreach ($quantites as $id => $nombre) {
            $produit = $this->em->find(Produit::class, $id, LockMode::PESSIMISTIC_WRITE);
            if (!$produit) {
                throw new \DomainException('Un article est indisponible.');
            }
            $produits[$id] = $produit;
        }

        return $produits;
    }

    public function synchroniser(Session $session): ?Paiement
    {
        return $this->em->wrapInTransaction(function () use ($session) {
            $paiement = $this->em->find(Paiement::class, $session->id, LockMode::PESSIMISTIC_WRITE);
            if (!$paiement || 'en_attente' !== $paiement->statut || false !== $session->livemode) {
                return $paiement;
            }

            if ('expired' === $session->status) {
                $paiement->expirer();
            } elseif ('complete' === $session->status && 'paid' === $session->payment_status) {
                if ('eur' !== $session->currency || $session->amount_total !== $paiement->centimes) {
                    throw new \DomainException('Montant Stripe incohérent.');
                }
                foreach ($this->verrouiller($paiement->quantites) as $id => $produit) {
                    $reste = $produit->getQuantite() - $paiement->quantites[$id];
                    if ($reste < 0) {
                        throw new \DomainException('Stock à vérifier après paiement.');
                    }
                    $produit->setQuantite($reste);
                }
                $paiement->confirmer();
            }

            return $paiement;
        });
    }
}
