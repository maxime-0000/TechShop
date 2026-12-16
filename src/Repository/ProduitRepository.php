<?php

namespace App\Repository;

use App\Entity\Produit;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ProduitRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Produit::class);
    }

    /** @return list<Produit> */
    public function findProduitsVedettes(): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.quantite > 0')
            ->andWhere('p.imageUrl IS NOT NULL')
            ->andWhere("p.imageUrl <> ''")
            ->orderBy('p.quantite', 'DESC')
            ->addOrderBy('p.id', 'DESC')
            ->setMaxResults(4)
            ->getQuery()
            ->getResult();
    }

    /** @return list<Produit> */
    public function findProduitsSimilaires(Produit $produit): array
    {
        if (null === $produit->getCategorie()) {
            return [];
        }

        return $this->createQueryBuilder('p')
            ->where('p.categorie = :categorie')
            ->andWhere('p.id <> :produit')
            ->andWhere('p.quantite > 0')
            ->setParameter('categorie', $produit->getCategorie())
            ->setParameter('produit', $produit->getId())
            ->orderBy('p.id', 'DESC')
            ->setMaxResults(4)
            ->getQuery()
            ->getResult();
    }

    // src/Repository/StatistiqueRepository.php
    public function searchByNom(?string $term): array
    {
        $qb = $this->createQueryBuilder('s')
            ->orderBy('s.nom', 'ASC');

        if ($term) {
            $qb->andWhere('s.nom LIKE :term')
            ->setParameter('term', '%' . $term . '%');
        }

        return $qb->getQuery()->getResult();
    }

    public function rechercherProduits(
    string $recherche = '',
    ?int $categorieId = null,
    ?float $prixMin = null,
    ?float $prixMax = null,
    bool $enStock = false,
    string $tri = 'nom_asc',
    ?int $marqueId = null
): array {
    $qb = $this->createQueryBuilder('p');

    if ($recherche !== '') {
        $qb->leftJoin('p.marque', 'marqueRecherche')
           ->andWhere('(p.nom LIKE :recherche OR marqueRecherche.nom LIKE :recherche)')
           ->setParameter('recherche', '%' . $recherche . '%');
    }

    if ($categorieId) {
        $qb->andWhere('p.categorie = :categorie')
           ->setParameter('categorie', $categorieId);
    }

    if ($marqueId) {
        $qb->andWhere('p.marque = :marque')
           ->setParameter('marque', $marqueId);
    }

    if ($prixMin !== null) {
        $qb->andWhere('p.prix >= :prixMin')
           ->setParameter('prixMin', $prixMin);
    }

    if ($prixMax !== null) {
        $qb->andWhere('p.prix <= :prixMax')
           ->setParameter('prixMax', $prixMax);
    }

    if ($enStock) {
        $qb->andWhere('p.quantite > 0');
    }

    match ($tri) {
        'nom_desc'  => $qb->orderBy('p.nom', 'DESC'),
        'prix_asc'  => $qb->orderBy('p.prix', 'ASC'),
        'prix_desc' => $qb->orderBy('p.prix', 'DESC'),
        default     => $qb->orderBy('p.nom', 'ASC'),
    };

    return $qb->getQuery()->getResult();
}

//    /**
//     * @return Produit[] Returns an array of Produit objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('p')
//            ->andWhere('p.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('p.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Produit
//    {
//        return $this->createQueryBuilder('p')
//            ->andWhere('p.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
