<?php

namespace App\Tests;

use App\Entity\Paiement;
use App\Entity\Produit;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\BackupGlobals;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

#[BackupGlobals(true)]
final class PaiementTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private Utilisateur $user;
    private int $id;

    protected function setUp(): void
    {
        foreach (['DATABASE_URL' => 'sqlite:///:memory:', 'STRIPE_SECRET_KEY' => 'sk_test_fake', 'STRIPE_WEBHOOK_SECRET' => 'whsec_fake'] as $name => $value) {
            $_SERVER[$name] = $_ENV[$name] = $value;
        }
        $this->client = self::createClient();
        $this->client->disableReboot();
        $this->client->catchExceptions(false);
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        self::assertTrue($this->em->getConnection()->getParams()['memory'] ?? false);
        (new SchemaTool($this->em))->createSchema(array_map($this->em->getClassMetadata(...), [
            Utilisateur::class, Produit::class, Paiement::class, \App\Entity\Categorie::class, \App\Entity\Marque::class,
        ]));
        $this->user = (new Utilisateur())->setEmail('test@example.org')->setPassword('test');
        $produit = (new Produit())->setNom('Casque')->setQuantite(3)->setPrix('12.50');
        $this->em->persist($this->user);
        $this->em->persist($produit);
        $this->em->flush();
        $this->id = $produit->getId();
        ApiRequestor::setHttpClient($this->createStub(ClientInterface::class));
    }

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(null);
        parent::tearDown();
    }

    public function testConnexionObligatoire(): void
    {
        $this->client->catchExceptions(true);
        $this->client->request('POST', '/panier/acheter');
        self::assertResponseRedirects('/login');
    }

    public function testJetonObligatoire(): void
    {
        $this->client->loginUser($this->user);
        $this->expectException(\Symfony\Component\Security\Core\Exception\InvalidCsrfTokenException::class);
        $this->client->request('POST', '/panier/acheter');
    }

    private function preparerPanier(): void
    {
        $this->client->loginUser($this->user);
        $session = self::getContainer()->get('session.factory')->createSession();
        $session->setId($this->client->getCookieJar()->get($session->getName())->getValue());
        $session->set('panier', [$this->id, $this->id]);
        $session->save();
    }

    public function testErreurStripeSansDivulgation(): void
    {
        $this->preparerPanier();
        $http = $this->createMock(ClientInterface::class);
        $http->expects(self::once())->method('request')->willThrowException(
            \Stripe\Exception\ApiConnectionException::factory('Network error [errno 60]: sk_test_confidentiel')
        );
        ApiRequestor::setHttpClient($http);
        $page = $this->client->request('GET', '/panier');
        $this->client->submit($page->selectButton('Tout payer avec Stripe')->form());
        self::assertResponseRedirects('/panier', 303);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-danger', 'cURL 60');
        self::assertSelectorTextNotContains('.alert-danger', 'sk_test_confidentiel');
        self::assertSelectorCount(2, 'tbody tr');
    }

    private function acheter(bool $tout): void
    {
        $this->preparerPanier();
        $http = $this->createMock(ClientInterface::class);
        $http->expects(self::once())->method('request')->willReturnCallback(function ($method, $url, $headers, $params) use ($tout) {
            self::assertArrayNotHasKey('payment_method_types', $params);
            self::assertSame(['card'], $params['allowed_payment_method_types']);
            self::assertSame('eur', $params['line_items'][0]['price_data']['currency']);
            self::assertSame(1250, $params['line_items'][0]['price_data']['unit_amount']);
            self::assertSame($tout ? 2 : 1, $params['line_items'][0]['quantity']);
            self::assertStringContainsString('{CHECKOUT_SESSION_ID}', $params['success_url']);

            return ['{"object":"checkout.session","id":"cs_test_1","url":"https://checkout.stripe.com/test"}', 200, []];
        });
        ApiRequestor::setHttpClient($http);
        $page = $this->client->request('GET', '/panier');
        $this->client->submit($page->selectButton($tout ? 'Tout payer avec Stripe' : 'Payer avec Stripe')->first()->form());
        self::assertResponseRedirects('https://checkout.stripe.com/test', 303);
        self::assertSame(3, $this->em->find(Produit::class, $this->id)->getQuantite());
    }

    private function webhook(int $montant, string $etat = 'complete', string $secret = 'whsec_fake'): void
    {
        $body = json_encode([
            'id' => 'evt_test', 'object' => 'event',
            'type' => 'expired' === $etat ? 'checkout.session.expired' : 'checkout.session.completed',
            'data' => ['object' => [
                'object' => 'checkout.session', 'id' => 'cs_test_1', 'status' => $etat,
                'livemode' => false, 'payment_status' => 'paid', 'amount_total' => $montant, 'currency' => 'eur',
            ]],
        ], JSON_THROW_ON_ERROR);
        $t = time();
        $signature = 't='.$t.',v1='.hash_hmac('sha256', $t.'.'.$body, $secret);
        $this->client->request('POST', '/stripe/webhook', [], [], ['HTTP_STRIPE_SIGNATURE' => $signature], $body);
    }

    public function testConfirmationUniqueEtPanierComplet(): void
    {
        $this->acheter(true);
        $this->webhook(2500, secret: 'incorrect');
        self::assertResponseStatusCodeSame(400);
        self::assertSame(3, $this->em->find(Produit::class, $this->id)->getQuantite());
        $this->webhook(2500);
        self::assertResponseStatusCodeSame(204);
        $this->webhook(2500);
        self::assertResponseStatusCodeSame(204);
        $this->em->clear();
        self::assertSame(1, $this->em->find(Produit::class, $this->id)->getQuantite());
        $this->client->request('GET', '/paiement/retour?session_id=cs_test_1');
        $this->client->followRedirect();
        self::assertSelectorTextContains('main', 'Votre panier est vide');
    }

    public function testUnSeulArticle(): void
    {
        $this->acheter(false);
        $this->webhook(1250);
        $this->client->request('GET', '/panier');
        self::assertSelectorCount(1, 'tbody tr');
        self::assertSame(2, $this->em->find(Produit::class, $this->id)->getQuantite());
    }

    public function testMontantIncorrect(): void
    {
        $this->acheter(true);
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Montant Stripe incohérent.');
        $this->webhook(1);
    }

    public function testRetourAvantWebhook(): void
    {
        $this->acheter(false);
        $http = $this->createMock(ClientInterface::class);
        $http->expects(self::once())->method('request')->willReturn([
            '{"object":"checkout.session","id":"cs_test_1","status":"complete","payment_status":"paid","amount_total":1250,"currency":"eur","livemode":false}', 200, [],
        ]);
        ApiRequestor::setHttpClient($http);
        $this->client->request('GET', '/paiement/retour?session_id=cs_test_1');
        $this->client->followRedirect();
        self::assertSelectorCount(1, 'tbody tr');
        $this->webhook(1250);
        self::assertSame(2, $this->em->find(Produit::class, $this->id)->getQuantite());
    }

    public function testAnnulationDepuisLePanier(): void
    {
        $this->acheter(true);
        $http = $this->createMock(ClientInterface::class);
        $http->expects(self::once())->method('request')->with('post', self::stringEndsWith('/cs_test_1/expire'))->willReturn([
            '{"object":"checkout.session","id":"cs_test_1","status":"expired","livemode":false}', 200, [],
        ]);
        ApiRequestor::setHttpClient($http);
        $page = $this->client->request('GET', '/panier');
        $this->client->submit($page->selectButton('Annuler le paiement')->form());
        $this->client->followRedirect();
        self::assertSelectorCount(2, 'tbody tr');
        self::assertSame('expire', $this->em->find(Paiement::class, 'cs_test_1')->statut);
        self::assertSame(3, $this->em->find(Produit::class, $this->id)->getQuantite());
    }

    public function testAutreCompte(): void
    {
        $this->acheter(true);
        $autre = (new Utilisateur())->setEmail('autre@example.org')->setPassword('test');
        $this->em->persist($autre);
        $this->em->flush();
        $this->client->loginUser($autre);
        $this->client->catchExceptions(true);
        $this->client->request('GET', '/paiement/retour?session_id=cs_test_1');
        self::assertResponseStatusCodeSame(404);
    }

    public function testExpiration(): void
    {
        $this->acheter(true);
        $this->webhook(2500, 'expired');
        self::assertSame('expire', $this->em->find(Paiement::class, 'cs_test_1')->statut);
        self::assertSame(3, $this->em->find(Produit::class, $this->id)->getQuantite());
        $this->client->request('GET', '/panier');
        self::assertSelectorCount(2, 'tbody tr');
    }
}
