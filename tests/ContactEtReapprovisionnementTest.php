<?php

namespace App\Tests;

use App\Entity\Categorie;
use App\Entity\CommandeReapprovisionnement;
use App\Entity\Fournisseur;
use App\Entity\Marque;
use App\Entity\Produit;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\BackupGlobals;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

#[BackupGlobals(true)]
final class ContactEtReapprovisionnementTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $_SERVER['DATABASE_URL'] = $_ENV['DATABASE_URL'] = 'sqlite:///:memory:';
        $this->client = self::createClient();
        $this->client->disableReboot();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        self::assertTrue($this->em->getConnection()->getParams()['memory'] ?? false);
        (new SchemaTool($this->em))->createSchema(array_map($this->em->getClassMetadata(...), [
            Utilisateur::class, Produit::class, Categorie::class, Marque::class,
            Fournisseur::class, CommandeReapprovisionnement::class,
        ]));
    }

    public function testFormulairesContact(): void
    {
        $this->client->request('GET', '/contact');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.stats-panel form select[name$="[probleme]"]');
        $this->client->clickLink('Avis client');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('[aria-current="page"].stats-btn', 'Avis client');
        self::assertSelectorCount(5, '.rating-option input[type="radio"]');
        self::assertSelectorExists('.stats-panel textarea');
    }

    public function testTableauEtHistorique(): void
    {
        $user = (new Utilisateur())->setEmail('stock@example.org')->setPassword('test')->setRoles(['ROLE_RESPONSABLE_ENTREPOT']);
        $fournisseur = new Fournisseur('Fournisseur test');
        $produit = (new Produit())->setNom('Casque')->setQuantite(3)->setFournisseur($fournisseur);
        $autre = (new Produit())->setNom('Clavier')->setQuantite(2);
        foreach ([$user, $fournisseur, $produit, $autre] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();
        $this->em->persist(new CommandeReapprovisionnement($fournisseur, [
            ['produitId' => $produit->getId(), 'nom' => 'Casque', 'quantite' => 4],
        ]));
        $this->em->flush();
        $this->client->loginUser($user);
        $this->client->request('GET', '/reapprovisionnement');
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, '.stats-table input[inputmode="numeric"]');
        self::assertSelectorTextContains('.stats-table', 'Fournisseur requis');
        self::assertSelectorExists('form button[type="submit"].stats-btn');
        self::assertSelectorTextContains('details li', 'Casque × 4');
    }
}
