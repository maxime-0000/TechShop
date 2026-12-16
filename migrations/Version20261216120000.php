<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216120000 extends AbstractMigration
{
    private const FOURNISSEURS = [
        'Apple' => 'Hexa Mobile Distribution',
        'Samsung' => 'Hexa Mobile Distribution',
        'ASUS' => 'Atlas Gaming Distribution',
        'Sony' => 'Sonorix Distribution',
        'JBL' => 'Sonorix Distribution',
        'Logitech' => 'Novatek Pro Distribution',
        'Nintendo' => 'Atlas Gaming Distribution',
        'AMD' => 'Atlas Gaming Distribution',
        'Corsair' => 'Atlas Gaming Distribution',
    ];

    private const PRODUITS = [
        [
            'nom' => 'Apple iPhone 16 Pro 128 Go',
            'stock' => 7,
            'prix' => '919.99',
            'description' => 'Smartphone en titane avec écran OLED de 6,3 pouces, puce A18 Pro et téléobjectif 5×.',
            'image' => 'https://static.s-sfr.fr/media/catalogue/article/mobile/ghlwlagr/1_Iphone16Pro_Black_211x351.png',
            'categorie' => 'Smartphones et tablettes',
            'marque' => 'Apple',
        ],
        [
            'nom' => 'Samsung Galaxy S25 128 Go',
            'stock' => 12,
            'prix' => '649.99',
            'description' => 'Smartphone 5G compact doté d’un écran AMOLED de 6,2 pouces et d’un triple appareil photo arrière.',
            'image' => 'https://cdn.idealo.com/folder/Product/205624/4/205624496/s4_produktbild_max/samsung-galaxy-s25-128-go-bleu-givre.jpg',
            'categorie' => 'Smartphones et tablettes',
            'marque' => 'Samsung',
        ],
        [
            'nom' => 'Samsung Galaxy Tab S10 FE 128 Go',
            'stock' => 8,
            'prix' => '449.99',
            'description' => 'Tablette de 10,9 pouces avec stylet S Pen, idéale pour annoter des documents ou dessiner.',
            'image' => 'https://boulanger.scene7.com/is/image/Boulanger/8806097201892_h_f_l_0?fmt=png-alpha&hei=535&wid=535',
            'categorie' => 'Smartphones et tablettes',
            'marque' => 'Samsung',
        ],
        [
            'nom' => 'Apple Mac mini M4 256 Go',
            'stock' => 6,
            'prix' => '669.99',
            'description' => 'Ordinateur de bureau compact avec puce Apple M4, 16 Go de mémoire unifiée et SSD de 256 Go.',
            'image' => 'https://admin.js.qa/media/catalog/product/6/0/601001000008849.jpg',
            'categorie' => 'Ordinateurs',
            'marque' => 'Apple',
        ],
        [
            'nom' => 'ASUS Vivobook S 14 OLED S5406',
            'stock' => 5,
            'prix' => '999.99',
            'description' => 'Portable 14 pouces avec écran OLED, processeur Intel Core Ultra et stockage SSD pour le travail en mobilité.',
            'image' => 'https://phucanhcdn.com/media/product/57521_s5406sa_pp060ws.jpg',
            'categorie' => 'Ordinateurs',
            'marque' => 'ASUS',
        ],
        [
            'nom' => 'Sony WF-1000XM5',
            'stock' => 11,
            'prix' => '199.99',
            'description' => 'Écouteurs Bluetooth intra-auriculaires avec réduction active du bruit et boîtier de recharge compact.',
            'image' => 'https://www.e-earphone.jp/cdn/shop/files/586626_1318674_1400x.jpg?v=1749781022',
            'categorie' => 'Audio',
            'marque' => 'Sony',
        ],
        [
            'nom' => 'JBL Charge 5 Noir',
            'stock' => 13,
            'prix' => '139.99',
            'description' => 'Enceinte Bluetooth résistante à l’eau et à la poussière, avec batterie externe intégrée pour recharger un appareil.',
            'image' => 'https://cdn.panacompu.com/cdn-img/pv/jbl-charge-5-front-view-black.jpg?fixedwidthheight=false&height=780&width=780',
            'categorie' => 'Audio',
            'marque' => 'JBL',
        ],
        [
            'nom' => 'Logitech MX Keys S Graphite',
            'stock' => 10,
            'prix' => '109.99',
            'description' => 'Clavier sans fil à touches profilées avec rétroéclairage et connexion à plusieurs appareils.',
            'image' => 'https://ecommerce.datablitz.com.ph/cdn/shop/files/mx-keys-s-keyboard-top-view-graphite-us_800x.jpg?v=1686373163',
            'categorie' => 'Périphériques informatiques',
            'marque' => 'Logitech',
        ],
        [
            'nom' => 'Logitech Brio 500 Graphite',
            'stock' => 9,
            'prix' => '99.99',
            'description' => 'Webcam USB-C Full HD 1080p avec correction automatique de l’éclairage et volet de confidentialité.',
            'image' => 'https://cdn.mwave.com.au/images/400/logitech_brio_500_full_hd_usbc_webcam_with_rightlight_4_with_hdr_graphite_ac57618_15.jpg',
            'categorie' => 'Périphériques informatiques',
            'marque' => 'Logitech',
        ],
        [
            'nom' => 'Sony DualSense Blanche',
            'stock' => 16,
            'prix' => '74.99',
            'description' => 'Manette sans fil pour PlayStation 5 avec retour haptique, gâchettes adaptatives et microphone intégré.',
            'image' => 'https://media.currys.biz/i/currysprod/10273335_005?%24l-large%24=&fmt=auto',
            'categorie' => 'Gaming et consoles',
            'marque' => 'Sony',
        ],
        [
            'nom' => 'Nintendo Switch Lite Turquoise',
            'stock' => 7,
            'prix' => '199.99',
            'description' => 'Console Nintendo compacte conçue pour jouer en mode portable, avec commandes intégrées et écran de 5,5 pouces.',
            'image' => 'https://cdn.ozone.hr/media/catalog/product/cache/1/image/9df78eab33525d08d6e5fb8d27136e95/n/i/f01b3e1b9f4537e0ec6ab4f6158a0eb7/nintendo-switch-lite---turquoise-30.jpg',
            'categorie' => 'Gaming et consoles',
            'marque' => 'Nintendo',
        ],
        [
            'nom' => 'Samsung 870 EVO 1 To',
            'stock' => 14,
            'prix' => '99.99',
            'description' => 'SSD interne SATA de 2,5 pouces et 1 To, adapté à la mise à niveau d’un ordinateur compatible.',
            'image' => 'https://www.rsm.co.il/images/itempics/MZ-77E1T0_111220231347252.jpg',
            'categorie' => 'Stockage',
            'marque' => 'Samsung',
        ],
        [
            'nom' => 'AMD Ryzen 7 9700X',
            'stock' => 6,
            'prix' => '309.99',
            'description' => 'Processeur de bureau AM5 à 8 cœurs et 16 threads, basé sur l’architecture Zen 5.',
            'image' => 'https://cdn.mos.cms.futurecdn.net/9a8hSDiwofiCnZVMpZkMaQ.jpg',
            'categorie' => 'CPU',
            'marque' => 'AMD',
        ],
        [
            'nom' => 'Corsair 4000D Airflow Noir',
            'stock' => 8,
            'prix' => '94.99',
            'description' => 'Boîtier moyen tour ATX avec façade ajourée et panneau latéral en verre trempé.',
            'image' => 'https://lcdi.fr/cdn/shop/files/corsair-4000d-airflow-noir.jpg?v=1745245056',
            'categorie' => 'Boîtier Ordinateur',
            'marque' => 'Corsair',
        ],
        [
            'nom' => 'Corsair Vengeance LPX DDR4 32 Go 3200 MHz',
            'stock' => 10,
            'prix' => '79.99',
            'description' => 'Kit de mémoire DDR4 composé de deux barrettes de 16 Go à dissipateur bas, pour cartes mères compatibles.',
            'image' => 'https://i5.walmartimages.com/asr/f897b60b-999e-406c-92c3-85168abe6cb0.2d5d5c9128f578fa572f56fe82ed2d8d.jpeg',
            'categorie' => 'RAM',
            'marque' => 'Corsair',
        ],
    ];

    public function getDescription(): string
    {
        return 'Ajoute 15 références au catalogue et associe chaque produit à un fournisseur.';
    }

    public function up(Schema $schema): void
    {
        foreach (self::PRODUITS as $produit) {
            $categorie = $this->connection->fetchOne('SELECT MIN(id) FROM categorie WHERE nom = ?', [$produit['categorie']]);
            $marque = $this->connection->fetchOne('SELECT MIN(id) FROM marque WHERE nom = ?', [$produit['marque']]);
            $libelle = self::FOURNISSEURS[$produit['marque']];
            $fournisseur = $this->connection->fetchOne('SELECT id FROM fournisseur WHERE libelle = ?', [$libelle]);

            $this->abortIf(!$categorie || !$marque || !$fournisseur, sprintf('Références manquantes pour « %s ».', $produit['nom']));
            $this->abortIf(
                false !== $this->connection->fetchOne('SELECT id FROM produit WHERE nom = ?', [$produit['nom']]),
                sprintf('Le produit « %s » existe déjà.', $produit['nom']),
            );

            $this->addSql(
                'INSERT INTO produit (nom, quantite, prix, description, image_url, categorie_id, marque_id, fournisseur_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$produit['nom'], $produit['stock'], $produit['prix'], $produit['description'], $produit['image'], (int) $categorie, (int) $marque, (int) $fournisseur],
            );
        }
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Les nouveaux produits peuvent faire partie de commandes ou avoir été modifiés depuis leur ajout.');
    }
}
