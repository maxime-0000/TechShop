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

        foreach ($panier as $id) {
            $produit = $produitRepository->find($id);

            if ($produit) {
                $produits[] = $produit;
                $total += PaiementService::centimes($produit->getPrix());
            }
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
}
