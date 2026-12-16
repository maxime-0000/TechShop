<?php

namespace App\Controller;

use App\Repository\ProduitRepository;
use App\Repository\CategorieRepository;
use App\Repository\MarqueRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class CatalogueController extends AbstractController
{
    public function __construct(
        private readonly ProduitRepository $produitRepository,
        private readonly CategorieRepository $categorieRepository,
        private readonly MarqueRepository $marqueRepository
    ) {
    }

    #[Route('/catalogue', name: 'catalogue', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $recherche = trim($request->query->getString('recherche'));
        $categorieId = $request->query->getInt('categorie', 0);
        $marqueId = $request->query->getInt('marque', 0);
        $prixMinSaisi = $request->query->getString('prixMin');
        $prixMaxSaisi = $request->query->getString('prixMax');
        $enStock = $request->query->getBoolean('enStock', false);
        $tri = $request->query->getString('tri', 'nom_asc');

        $prixMin = is_numeric($prixMinSaisi)
            ? (float) $prixMinSaisi
            : null;

        $prixMax = is_numeric($prixMaxSaisi)
            ? (float) $prixMaxSaisi
            : null;

        $erreurs = [];

        if ($prixMinSaisi !== '' && ($prixMin === null || $prixMin < 0)) {
            $erreurs[] = 'Le prix minimum doit être un nombre positif ou nul.';
        }

        if ($prixMaxSaisi !== '' && ($prixMax === null || $prixMax < 0)) {
            $erreurs[] = 'Le prix maximum doit être un nombre positif ou nul.';
        }

        if ($prixMin !== null && $prixMax !== null && $prixMin > $prixMax) {
            $erreurs[] = 'Le prix minimum ne peut pas dépasser le prix maximum.';
        }

        $trisAutorises = [
            'nom_asc',
            'nom_desc',
            'prix_asc',
            'prix_desc'
        ];

        if (!in_array($tri, $trisAutorises, true)) {
            $tri = 'nom_asc';
        }

        $categories = $this->categorieRepository->findBy(
            [],
            ['nom' => 'ASC']
        );

        $marques = $this->marqueRepository->findBy(
            [],
            ['nom' => 'ASC']
        );

        $categorieActive = null;
        $marqueActive = null;

        if ($categorieId !== 0) {
            $categorieActive = $this->categorieRepository->find($categorieId);

            if (!$categorieActive) {
                throw $this->createNotFoundException(
                    'Cette catégorie n’existe pas.'
                );
            }
        }

        if ($marqueId !== 0) {
            $marqueActive = $this->marqueRepository->find($marqueId);

            if (!$marqueActive) {
                throw $this->createNotFoundException(
                    'Cette marque n’existe pas.'
                );
            }
        }

        $produits = $erreurs === []
            ? $this->produitRepository->rechercherProduits(
                $recherche,
                $categorieActive?->getId(),
                $prixMin,
                $prixMax,
                $enStock,
                $tri,
                $marqueActive?->getId()
            )
            : [];

        return $this->render('catalogue.html.twig', [
            'produits' => $produits,
            'categories' => $categories,
            'categorieActive' => $categorieActive,
            'marques' => $marques,
            'marqueActive' => $marqueActive,
            'recherche' => $recherche,
            'prixMin' => $prixMinSaisi,
            'prixMax' => $prixMaxSaisi,
            'enStock' => $enStock,
            'tri' => $tri,
            'erreurs' => $erreurs,
            'favoris' => $request->getSession()->get('favoris', []),
            'comparateur' => $request->getSession()->get('comparateur', [])
        ]);
    }

    #[Route('/catalogue/{id}', name: 'produit_detail', requirements: ['id' => '\d+'])]
    public function detail(int $id): Response
    {
        $produit = $this->produitRepository->find($id);

        if (!$produit) {
            throw $this->createNotFoundException(
                'Ce produit n’existe pas.'
            );
        }

        return $this->render('catalogue/detail.html.twig', [
            'produit' => $produit,
            'similaires' => $this->produitRepository->findProduitsSimilaires($produit),
        ]);
    }
}
