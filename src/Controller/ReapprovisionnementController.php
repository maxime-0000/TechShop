<?php

namespace App\Controller;

use App\Entity\CommandeReapprovisionnement;
use App\Form\ReapprovisionnementType;
use App\Repository\ProduitRepository;
use App\Service\ReapprovisionnementService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_RESPONSABLE_ENTREPOT')]
final class ReapprovisionnementController extends AbstractController
{
    #[Route('/reapprovisionnement', name: 'app_reapprovisionnement', methods: ['GET', 'POST'])]
    public function __invoke(
        Request $request,
        ProduitRepository $produits,
        EntityManagerInterface $entityManager,
        ReapprovisionnementService $service,
    ): Response {
        $catalogue = $produits->findBy([], ['nom' => 'ASC']);
        $form = $this->createForm(ReapprovisionnementType::class, null, ['produits' => $catalogue]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $nombre = $service->commander($catalogue, $form->getData() ?? []);
            if ($nombre > 0) {
                $this->addFlash('succes_reapprovisionnement', 1 === $nombre
                    ? 'La commande fournisseur a été enregistrée.'
                    : sprintf('%d commandes fournisseurs ont été enregistrées.', $nombre));

                return $this->redirectToRoute('app_reapprovisionnement', status: Response::HTTP_SEE_OTHER);
            }

            $form->addError(new FormError('Indiquez une quantité pour au moins un produit.'));
        }

        return $this->render('reapprovisionnement/index.html.twig', [
            'produits' => $catalogue,
            'form' => $form,
            'commandes' => $entityManager->getRepository(CommandeReapprovisionnement::class)->findBy([], ['id' => 'DESC'], 20),
        ]);
    }
}
