<?php

namespace App\Controller;

use App\Repository\ProduitRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PanierController extends AbstractController
{
    #[Route('/panier', name: 'panier')]
    public function index(Request $request, ProduitRepository $produitRepository): Response
    {
        $panier = $request->getSession()->get('panier', []);
        $produits = [];
        $total = 0;

        foreach ($panier as $id) {
            $produit = $produitRepository->find($id);

            if ($produit) {
                $produits[] = $produit;
                $total += (int) str_replace('.', '', $produit->getPrix());
            }
        }

        return $this->render('panier.html.twig', [
            'produits' => $produits,
            'total' => $total / 100
        ]);
    }

    #[Route('/panier/ajouter/{id}', name: 'panier_ajouter', methods: ['POST'])]
    public function ajouter(int $id, Request $request, ProduitRepository $produitRepository): Response
    {
        if (!$this->isCsrfTokenValid('panier', $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $produit = $produitRepository->find($id);

        if (!$produit) {
            throw $this->createNotFoundException();
        }

        $panier = $request->getSession()->get('panier', []);
        $panier[] = $id;

        $request->getSession()->set('panier', $panier);

        return $this->redirectToRoute('catalogue', [], 303);
    }

    #[Route('/panier/supprimer/{id}', name: 'panier_supprimer', methods: ['POST'])]
    public function supprimer(int $id, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('panier', $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $panier = $request->getSession()->get('panier', []);
        $position = array_search($id, $panier);

        if ($position !== false) {
            unset($panier[$position]);
        }

        $request->getSession()->set('panier', array_values($panier));

        return $this->redirectToRoute('panier', [], 303);
    }

    #[Route('/panier/vider', name: 'panier_vider', methods: ['POST'])]
    public function vider(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('panier', $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $request->getSession()->remove('panier');

        return $this->redirectToRoute('panier', [], 303);
    }

    #[Route('/panier/acheter/{id}', name: 'panier_acheter_produit', methods: ['POST'])]
    public function acheterProduit(
        int $id,
        Request $request,
        ProduitRepository $produitRepository,
        EntityManagerInterface $entityManager
    ): Response
    {
        if (!$this->isCsrfTokenValid('panier', $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $panier = $request->getSession()->get('panier', []);
        $position = array_search($id, $panier);

        if ($position === false) {
            $this->addFlash('danger', 'Ce produit ne se trouve pas dans votre panier.');

            return $this->redirectToRoute('panier', [], 303);
        }

        $produit = $produitRepository->find($id);

        if (!$produit) {
            $this->addFlash('danger', 'Ce produit est indisponible.');

            return $this->redirectToRoute('panier', [], 303);
        }

        if ($produit->getQuantite() <= 0) {
            $this->addFlash('danger', 'Ce produit est en rupture de stock.');

            return $this->redirectToRoute('panier', [], 303);
        }

        $produit->setQuantite($produit->getQuantite() - 1);

        $entityManager->flush();

        unset($panier[$position]);

        $request->getSession()->set('panier', array_values($panier));

        $this->addFlash('success', 'Achat réussi : ' . $produit->getNom());

        return $this->redirectToRoute('panier', [], 303);
    }

    #[Route('/panier/acheter', name: 'panier_acheter', methods: ['POST'])]
    public function acheter(
        Request $request,
        ProduitRepository $produitRepository,
        EntityManagerInterface $entityManager
    ): Response
    {
        if (!$this->isCsrfTokenValid('panier', $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $panier = $request->getSession()->get('panier', []);

        if (empty($panier)) {
            $this->addFlash('danger', 'Votre panier est vide.');

            return $this->redirectToRoute('panier', [], 303);
        }

        $quantites = array_count_values($panier);
        $produits = [];

        foreach ($quantites as $id => $quantite) {
            $produit = $produitRepository->find($id);

            if (!$produit) {
                $this->addFlash('danger', 'Un produit est indisponible.');

                return $this->redirectToRoute('panier', [], 303);
            }

            if ($produit->getQuantite() < $quantite) {
                $this->addFlash(
                    'danger',
                    'Stock insuffisant pour : ' . $produit->getNom()
                );

                return $this->redirectToRoute('panier', [], 303);
            }

            $produits[$id] = $produit;
        }

        foreach ($quantites as $id => $quantite) {
            $produit = $produits[$id];

            $produit->setQuantite(
                $produit->getQuantite() - $quantite
            );
        }

        $entityManager->flush();

        $request->getSession()->remove('panier');

        $this->addFlash('success', 'Votre achat a été effectué avec succès !');

        return $this->redirectToRoute('panier', [], 303);
    }
}