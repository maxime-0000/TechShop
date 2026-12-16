<?php

namespace App\Service;

use App\Entity\CommandeReapprovisionnement;
use App\Entity\Produit;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;

final readonly class ReapprovisionnementService
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * @return list<array{commande: int, fournisseur: string, date: \DateTimeImmutable, quantite: int}>
     */
    public function historiqueProduit(int $produitId): array
    {
        $commandes = $this->entityManager->createQueryBuilder()
            ->select('commande', 'fournisseur')
            ->from(CommandeReapprovisionnement::class, 'commande')
            ->join('commande.fournisseur', 'fournisseur')
            ->orderBy('commande.id', 'DESC')
            ->getQuery()
            ->toIterable([], Query::HYDRATE_ARRAY);

        $historique = [];
        foreach ($commandes as $commande) {
            foreach ($commande['lignes'] as $ligne) {
                if ($ligne['produitId'] !== $produitId) {
                    continue;
                }

                $historique[] = [
                    'commande' => $commande['id'],
                    'fournisseur' => $commande['fournisseur']['libelle'],
                    'date' => $commande['creeLe'],
                    'quantite' => $ligne['quantite'],
                ];
            }
        }

        return $historique;
    }

    /** @param list<Produit> $produits */
    public function commander(array $produits, array $quantites): int
    {
        $commandes = [];

        foreach ($produits as $produit) {
            $fournisseur = $produit->getFournisseur();
            $quantite = (int) ($quantites['produit_'.$produit->getId()] ?? 0);
            if (null === $fournisseur || $quantite <= 0) {
                continue;
            }

            $commandes[$fournisseur->id]['fournisseur'] = $fournisseur;
            $commandes[$fournisseur->id]['lignes'][] = [
                'produitId' => $produit->getId(),
                'nom' => $produit->getNom(),
                'quantite' => $quantite,
            ];
        }

        foreach ($commandes as $commande) {
            $this->entityManager->persist(new CommandeReapprovisionnement($commande['fournisseur'], $commande['lignes']));
        }
        if ([] !== $commandes) {
            $this->entityManager->flush();
        }

        return count($commandes);
    }
}
