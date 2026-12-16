<?php

namespace App\Controller;

use App\Service\ReapprovisionnementService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class StockEntrepotController extends AbstractController
{
    #[Route('/stock-entrepot', name: 'app_stock_entrepot', methods: ['GET'])]
    #[IsGranted('ROLE_RESPONSABLE_ENTREPOT')]
    public function __invoke(ReapprovisionnementService $reapprovisionnement): Response
    {
        return $this->render('reapprovisionnement/stock_entrepot.html.twig', [
            'produits' => $reapprovisionnement->stockEntrepot(),
        ]);
    }
}
