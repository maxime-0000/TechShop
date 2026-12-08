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

    public function rechercherProduits(
        string $recherche = '',
        ?int $categorie = null,
        ?float $prixMin = null,
        ?float $prixMax = null,
        bool $enStock = false,
        string $tri = 'nom_asc',
        ?int $marque = null
    ): array {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.categorie', 'c')
            ->addSelect('c')
            ->leftJoin('p.marque', 'm')
            ->addSelect('m');

        if ($recherche !== '') {
            $qb->andWhere('LOWER(p.nom) LIKE LOWER(:recherche)')
                ->setParameter('recherche', '%' . $recherche . '%');
        }

        if ($categorie !== null) {
            $qb->andWhere('c.id = :categorie')
                ->setParameter('categorie', $categorie);
        }

        if ($marque !== null) {
            $qb->andWhere('m.id = :marque')
                ->setParameter('marque', $marque);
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

        switch ($tri) {
            case 'prix_asc':
                $qb->orderBy('p.prix', 'ASC');
                break;

            case 'prix_desc':
                $qb->orderBy('p.prix', 'DESC');
                break;

            case 'nom_desc':
                $qb->orderBy('p.nom', 'DESC');
                break;

            default:
                $qb->orderBy('p.nom', 'ASC');
                break;
        }

        return $qb->addOrderBy('p.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}