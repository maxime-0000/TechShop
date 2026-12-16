<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216100000 extends AbstractMigration
{
    private const PRODUCTS = [
        [
            'nom' => 'Samsung Galaxy A56 5G 128 Go',
            'quantite' => 12,
            'description' => 'Smartphone 5G avec écran Super AMOLED 120 Hz de 6,7 pouces, triple appareil photo, batterie de 5 000 mAh et protection IP67.',
            'image' => 'https://api.samsungmobilepress.com/file/B9C14E432C1BF897D582FE817FC9367183CF59051B1BA191E37F356972A83FA5F2E483CAEE6B522BA5182EC2A5DEC534E5BBB11DB1CFE09ABEB42DA9D3D510ACB58B642DEB837223F9ADA59715AED09DE235FD3D9B16D6BB2C77DFB4581F10703541C70F89707D1FA27591BC5FF5B0FE44D07BEF05D1F',
            'prix' => '449.99',
            'categorie' => 'Smartphones et tablettes',
            'marque' => 'Samsung',
        ],
        [
            'nom' => 'Apple iPhone 16e 128 Go',
            'quantite' => 8,
            'description' => 'iPhone avec puce A18, écran Super Retina XDR de 6,1 pouces, appareil photo Fusion 48 Mpx et connectivité 5G.',
            'image' => 'https://cdn.idealo.com/folder/Product/205943/3/205943388/s4_produktbild_max/apple-iphone-16e-128-go-noir.jpg',
            'prix' => '579.99',
            'categorie' => 'Smartphones et tablettes',
            'marque' => 'Apple',
        ],
        [
            'nom' => 'Apple iPad mini A17 Pro 128 Go',
            'quantite' => 7,
            'description' => 'Tablette compacte avec écran Liquid Retina de 8,3 pouces, puce A17 Pro, Touch ID et compatibilité avec Apple Pencil Pro.',
            'image' => 'https://powermaccenter.com/cdn/shop/files/iPad_mini_Blue_PDP_Image_Position_2_WiFi__WWEN.jpg?v=1729009125',
            'prix' => '609.00',
            'categorie' => 'Smartphones et tablettes',
            'marque' => 'Apple',
        ],
        [
            'nom' => 'ASUS Zenbook 14 OLED Ultra 7',
            'quantite' => 5,
            'description' => 'Ordinateur portable 14 pouces avec écran OLED 2,8K, processeur Intel Core Ultra 7, 16 Go de mémoire et SSD de 1 To.',
            'image' => 'https://media2.nbb-cdn.de/images/products/Zenbook_14_OLED_UX3405MA_Ponder_Blue_Product_photo_05_ab00.png?size=400',
            'prix' => '1099.00',
            'categorie' => 'Ordinateurs',
            'marque' => 'ASUS',
        ],
        [
            'nom' => 'Apple MacBook Air M4 13 pouces 256 Go',
            'quantite' => 4,
            'description' => 'Ordinateur portable fin et léger avec puce Apple M4, écran Liquid Retina de 13,6 pouces, 16 Go de mémoire unifiée et SSD de 256 Go.',
            'image' => 'https://cdn.jiostore.online/v2/jmd-asp/jdprod/wrkr/products/pictures/item/free/original/apple/494494507/0/0wph2BMyo0-b2mVpjQsGb-Apple-M4-MacBook-Air-494494507-i-1-1200Wx1200H.jpeg',
            'prix' => '1199.00',
            'categorie' => 'Ordinateurs',
            'marque' => 'Apple',
        ],
        [
            'nom' => 'Nintendo Switch 2 256 Go',
            'quantite' => 6,
            'description' => 'Console hybride avec écran HDR de 7,9 pouces, stockage de 256 Go et nouvelles manettes Joy-Con 2 à fixation magnétique.',
            'image' => 'https://i5.walmartimages.com/asr/db472e8e-6727-4ce0-a7ae-97501cfc193a.b5e8c6c94334ea01639b4457d98abe62.jpeg',
            'prix' => '469.99',
            'categorie' => 'Gaming et consoles',
            'marque' => 'Nintendo',
        ],
        [
            'nom' => 'ASUS ROG Ally X 1 To',
            'quantite' => 4,
            'description' => 'Console portable sous Windows 11 avec processeur AMD Ryzen Z1 Extreme, écran Full HD 120 Hz, 24 Go de mémoire et SSD de 1 To.',
            'image' => 'https://img.pccomponentes.com/articles/1085/10855993/1108-asus-rog-ally-x-2024-consola-portatil-gaming-7-ryzen-z1-extreme-24gb-1tb-w11-game-pass-3-meses.jpg',
            'prix' => '899.99',
            'categorie' => 'Gaming et consoles',
            'marque' => 'ASUS',
        ],
        [
            'nom' => 'Sony WH-1000XM6',
            'quantite' => 8,
            'description' => 'Casque Bluetooth à réduction de bruit active avec processeur QN3, microphones pour des appels clairs et conception pliable.',
            'image' => 'https://store.sony.com.au/dw/image/v2/ABBC_PRD/on/demandware.static/-/Sites-sony-master-catalog/default/dw361ba9f6/images/WH1000XM6L/WH1000XM6L.png?sh=710&sm=fit&sw=710',
            'prix' => '449.99',
            'categorie' => 'Audio',
            'marque' => 'Sony',
        ],
        [
            'nom' => 'JBL Tune 770NC',
            'quantite' => 14,
            'description' => 'Casque sans fil pliable avec réduction de bruit adaptative, son JBL Pure Bass et jusqu’à 70 heures d’autonomie.',
            'image' => 'https://ch.jbl.com/dw/image/v2/BFND_PRD/on/demandware.static/-/Sites-masterCatalog_Harman/default/dw03df3b8a/1.JBL_Tune_770NC_Product%20Image_Hero_Black.png?sh=680&sw=680',
            'prix' => '99.99',
            'categorie' => 'Audio',
            'marque' => 'JBL',
        ],
        [
            'nom' => 'Logitech MX Master 3S',
            'quantite' => 10,
            'description' => 'Souris sans fil ergonomique avec capteur 8 000 PPP, suivi sur le verre, clics silencieux et molette MagSpeed.',
            'image' => 'https://cdn11.bigcommerce.com/s-k0ph0vmhvw/images/stencil/1280x1280/products/1652/2874/mx-master-3s-mouse-front-view-black__24722.1674750981.png?c=1%3Fimbypass%3Don',
            'prix' => '99.99',
            'categorie' => 'Périphériques informatiques',
            'marque' => 'Logitech',
        ],
        [
            'nom' => 'Corsair HS80 MAX Wireless',
            'quantite' => 7,
            'description' => 'Casque gaming sans fil avec audio spatial Dolby Atmos, connexion 2,4 GHz ou Bluetooth et microphone rabattable.',
            'image' => 'https://d1q3zw97enxzq2.cloudfront.net/images/HS80_MAX_WIRELESS_ANTHRACITE_RENDE.width-620.format-jpeg.jpg',
            'prix' => '169.99',
            'categorie' => 'Audio',
            'marque' => 'Corsair',
        ],
        [
            'nom' => 'Samsung T7 Shield 1 To',
            'quantite' => 11,
            'description' => 'SSD externe portable USB-C de 1 To, conçu pour les déplacements avec boîtier renforcé résistant à l’eau et à la poussière.',
            'image' => 'https://online.challenger.sg/cdn/shop/files/8806092310131_CURDtDLpyA7ZtTVc1sq6AhJifMWNss0u9agQyviw.jpg?v=1755900198',
            'prix' => '139.99',
            'categorie' => 'Stockage',
            'marque' => 'Samsung',
        ],
        [
            'nom' => 'GeForce RTX 5070 Ti 16 Go',
            'quantite' => 3,
            'description' => 'Carte graphique NVIDIA Blackwell avec 16 Go de mémoire GDDR7, ray tracing et prise en charge de DLSS 4.',
            'image' => 'https://static.topbiz.fr/7470879-large_default/pny-geforce-rtx-5070-ti-16gb-nvidia.jpg',
            'prix' => '999.99',
            'categorie' => 'Carte Graphique',
            'marque' => 'NVIDIA',
        ],
        [
            'nom' => 'AMD Ryzen 5 9600X',
            'quantite' => 6,
            'description' => 'Processeur de bureau AM5 à 6 cœurs et 12 threads, architecture Zen 5 et fréquence boost jusqu’à 5,4 GHz.',
            'image' => 'https://tshop.r10s.jp/psidekick/cabinet/biiino/item/main-image/imgrc0120271522.jpg?fitin=720%3A720',
            'prix' => '279.99',
            'categorie' => 'CPU',
            'marque' => 'AMD',
        ],
        [
            'nom' => 'ASUS TUF Gaming B850-PLUS WIFI',
            'quantite' => 5,
            'description' => 'Carte mère ATX AM5 pour processeurs AMD Ryzen, avec mémoire DDR5, PCIe 5.0 et Wi-Fi 7 intégré.',
            'image' => 'https://media2.nbb-cdn.de/images/products/01_ATX_TUF_GAMING_B850-PLUS_WIFI_with-box_c461.jpg',
            'prix' => '229.99',
            'categorie' => 'Carte Mère',
            'marque' => 'ASUS',
        ],
    ];

    public function getDescription(): string
    {
        return 'Ajoute 15 produits au catalogue avec descriptions, images, prix, catégories et marques.';
    }

    public function up(Schema $schema): void
    {
        foreach (self::PRODUCTS as $product) {
            $categoryId = $this->connection->fetchOne('SELECT id FROM categorie WHERE nom = ?', [$product['categorie']]);
            $brandId = $this->connection->fetchOne('SELECT id FROM marque WHERE nom = ?', [$product['marque']]);
            $existingProductId = $this->connection->fetchOne('SELECT id FROM produit WHERE nom = ?', [$product['nom']]);

            $this->abortIf($categoryId === false, sprintf('La catégorie « %s » est absente.', $product['categorie']));
            $this->abortIf($brandId === false, sprintf('La marque « %s » est absente.', $product['marque']));
            $this->abortIf($existingProductId !== false, sprintf('Le produit « %s » existe déjà.', $product['nom']));

            $this->addSql(
                'INSERT INTO produit (nom, quantite, description, image_url, prix, categorie_id, marque_id) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [
                    $product['nom'],
                    $product['quantite'],
                    $product['description'],
                    $product['image'],
                    $product['prix'],
                    (int) $categoryId,
                    (int) $brandId,
                ],
            );
        }
    }

    public function down(Schema $schema): void
    {
        $names = array_column(self::PRODUCTS, 'nom');
        $placeholders = implode(', ', array_fill(0, count($names), '?'));

        $this->addSql(sprintf('DELETE FROM produit WHERE nom IN (%s)', $placeholders), $names);
    }
}
