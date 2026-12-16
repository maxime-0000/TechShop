<?php
// src/Controller/LuckyController.php
namespace App\Controller;
use App\Repository\CategorieRepository;
use App\Repository\ProduitRepository;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

class LuckyController extends AbstractController
{
    #[Route('/', name: 'accueil')]
    public function number(ProduitRepository $produits, CategorieRepository $categories): Response
    {
        return $this->render('accueil.html.twig', [
            'produits' => $produits->findProduitsVedettes(),
            'nouveautes' => $produits->findBy([], ['id' => 'DESC'], 4),
            'categories' => $categories->findBy([], ['nom' => 'ASC']),
        ]);
    }
}
