<?php

namespace App\Controller;

use App\Repository\ProduitRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class FavorisController extends AbstractController
{
    #[Route('/favoris', name: 'favoris', methods: ['GET'])]
    public function index(
        Request $request,
        ProduitRepository $repository
    ): Response {
        $ids = $request->getSession()->get('favoris', []);

        $produits = $repository->findBy(
            ['id' => $ids],
            ['nom' => 'ASC']
        );

        return $this->render('favoris.html.twig', [
            'produits' => $produits
        ]);
    }

    #[Route('/favoris/modifier/{id}', name: 'favoris_modifier', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function modifier(
        int $id,
        Request $request,
        ProduitRepository $repository
    ): Response {
        if (!$this->isCsrfTokenValid('favoris', $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $ids = $request->getSession()->get('favoris', []);

        if (in_array($id, $ids, true)) {
            $ids = array_values(array_diff($ids, [$id]));
        } else {
            if (!$repository->find($id)) {
                throw $this->createNotFoundException();
            }

            $ids[] = $id;
        }

        $request->getSession()->set('favoris', $ids);

        if ($request->request->get('origine') === 'favoris') {
            return $this->redirectToRoute('favoris', [], 303);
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
}