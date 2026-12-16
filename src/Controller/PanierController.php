<?php

namespace App\Controller;

use App\Entity\Paiement;
use App\Service\PaiementService;
use App\Repository\ProduitRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PanierController extends AbstractController
{
    #[Route('/panier', name: 'panier')]
    public function index(Request $request, ProduitRepository $produitRepository, EntityManagerInterface $em): Response
    {
        $panier = $request->getSession()->get('panier', []);
        $enCours = null;
        if ($client = $this->getUser()) {
            $session = $request->getSession();
            if ($reference = $session->get('checkout')) {
                $paiement = $em->find(Paiement::class, $reference);
                if ($paiement && $paiement->utilisateur === $client && 'paye' === $paiement->statut) {
                    foreach ($paiement->quantites as $id => $nombre) {
                        while ($nombre-- > 0 && false !== ($position = array_search($id, $panier, true))) {
                            unset($panier[$position]);
                        }
                    }
                    $session->set('panier', array_values($panier));
                    $session->remove('checkout');
                    $this->addFlash('success', 'Paiement de test confirmé. Merci pour votre achat !');
                }
            }
            $enCours = $em->getRepository(Paiement::class)->findOneBy(['utilisateur' => $client, 'statut' => 'en_attente']);
        }
        $produits = [];
        $total = 0;

        $quantites = array_count_values($panier);
        foreach ($produitRepository->findBy(['id' => array_keys($quantites)], ['nom' => 'ASC']) as $produit) {
            $quantite = $quantites[$produit->getId()];
            $sousTotal = PaiementService::centimes($produit->getPrix()) * $quantite;
            $produits[] = ['produit' => $produit, 'quantite' => $quantite, 'sousTotal' => $sousTotal / 100];
            $total += $sousTotal;
        }

        return $this->render('panier.html.twig', [
            'produits' => $produits,
            'enCours' => $enCours,
            'total' => $total / 100,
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
        if ((array_count_values($panier)[$id] ?? 0) >= $produit->getQuantite()) {
            $this->addFlash('warning', 'Il n’y a pas assez de stock pour ajouter une unité de ce produit.');
        } else {
            $panier[] = $id;
            $request->getSession()->set('panier', $panier);
            $this->addFlash('success', sprintf('« %s » a été ajouté à votre panier.', $produit->getNom()));
        }

        if ('fiche' === $request->request->getString('origine')) {
            return $this->redirectToRoute('produit_detail', ['id' => $id], 303);
        }

        $filtres = array_intersect_key($request->request->all('filtres'), array_flip([
            'recherche', 'categorie', 'marque', 'prixMin', 'prixMax', 'enStock', 'tri',
        ]));

        return $this->redirectToRoute('catalogue', array_filter($filtres, 'is_scalar'), 303);
    }

    #[Route('/panier/quantite/{id}', name: 'panier_quantite', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function quantite(int $id, Request $request, ProduitRepository $produitRepository): Response
    {
        if (!$this->isCsrfTokenValid('panier', $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $session = $request->getSession();
        $panier = $session->get('panier', []);
        $positions = array_keys($panier, $id, true);
        $actuelle = count($positions);
        $quantite = $request->request->getInt('quantite', -1);
        if (0 === $actuelle || $quantite < 0) {
            return $this->redirectToRoute('panier', [], 303);
        }

        if ($quantite > $actuelle) {
            $produit = $produitRepository->find($id);
            if ($quantite > ($produit?->getQuantite() ?? 0)) {
                $this->addFlash('warning', 'Cette quantité dépasse le stock disponible.');

                return $this->redirectToRoute('panier', [], 303);
            }

            $panier = [...$panier, ...array_fill(0, $quantite - $actuelle, $id)];
        } else {
            foreach (array_slice($positions, $quantite) as $position) {
                unset($panier[$position]);
            }
        }
        $session->set('panier', array_values($panier));

        return $this->redirectToRoute('panier', [], 303);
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
}
