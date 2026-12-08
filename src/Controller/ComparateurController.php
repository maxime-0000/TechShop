<?php

namespace App\Controller;

use App\Repository\ProduitRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ComparateurController extends AbstractController
{
    #[Route('/comparateur', name: 'comparateur', methods: ['GET'])]
    public function index(
        Request $request,
        ProduitRepository $repository
    ): Response {
        $ids = $request->getSession()->get('comparateur', []);

        $produits = $repository->findBy(
            ['id' => $ids],
            ['nom' => 'ASC']
        );

        return $this->render('comparateur.html.twig', [
            'produits' => $produits
        ]);
    }

    #[Route('/comparateur/modifier/{id}', name: 'comparateur_modifier', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function modifier(
        int $id,
        Request $request,
        ProduitRepository $repository
    ): Response {
        if (!$this->isCsrfTokenValid('comparateur', $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $ids = $request->getSession()->get('comparateur', []);

        if (in_array($id, $ids, true)) {
            $ids = array_values(array_diff($ids, [$id]));
        } elseif (count($ids) >= 3) {
            $this->addFlash(
                'warning',
                'Vous pouvez comparer trois produits maximum.'
            );
        } else {
            if (!$repository->find($id)) {
                throw $this->createNotFoundException();
            }

            $ids[] = $id;
        }

        $request->getSession()->set('comparateur', $ids);

        if ($request->request->get('origine') === 'comparateur') {
            return $this->redirectToRoute('comparateur', [], 303);
        }

        $filtres = array_intersect_key(
            $request->request->all('filtres'),
            array_flip([
                'categorie',
                'marque',
                'recherche',
                'prixMin',
                'prixMax',
                'enStock',
                'tri'
            ])
        );

        $filtres = array_filter($filtres, 'is_scalar');

        return $this->redirectToRoute('catalogue', $filtres, 303);
    }

    #[Route('/comparateur/vider', name: 'comparateur_vider', methods: ['POST'])]
    public function vider(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('comparateur', $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $request->getSession()->remove('comparateur');

        return $this->redirectToRoute('comparateur', [], 303);
    }
}