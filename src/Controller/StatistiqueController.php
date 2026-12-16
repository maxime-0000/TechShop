<?php

namespace App\Controller;

use App\Repository\ProduitRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/statistique')]
#[IsGranted('ROLE_ADMIN' or is_granted('ROLE_RESPONSABLE_ENTREPOT'))]
class StatistiqueController extends AbstractController
{
    // En dessous (ou égal) à ce nombre d'unités, le stock est considéré comme faible
    private const SEUIL_BAS = 5;

    #[Route(name: 'app_statistique_index', methods: ['GET'])]
    public function index(Request $request, ProduitRepository $produitRepository): Response
    {
        $recherche = trim($request->query->getString('q'));

        // Chiffres clés : calculés sur tous les produits
        $unites = 0;
        $valeurStock = 0;
        $repartition = ['ok' => 0, 'low' => 0, 'out' => 0];

        $tous = $produitRepository->findAll();
        foreach ($tous as $produit) {
            $quantite = $produit->getQuantite() ?? 0;

            $unites += $quantite;
            $valeurStock += $quantite * ($produit->getPrix() ?? 0);

            if ($quantite <= 0) {
                $repartition['out']++;
            } elseif ($quantite <= self::SEUIL_BAS) {
                $repartition['low']++;
            } else {
                $repartition['ok']++;
            }
        }

        // Tableau : filtré par nom si une recherche est saisie
        $produits = $produitRepository->rechercherProduits($recherche);

        $quantiteMax = 1;
        foreach ($produits as $produit) {
            $quantiteMax = max($quantiteMax, $produit->getQuantite() ?? 0);
        }

        return $this->render('statistique/index.html.twig', [
            'recherche' => $recherche,
            'produits' => $produits,
            'totalProduits' => count($tous),
            'unites' => $unites,
            'valeurStock' => $valeurStock,
            'repartition' => $repartition,
            'seuil' => self::SEUIL_BAS,
            'quantiteMax' => $quantiteMax,
        ]);
    }
}