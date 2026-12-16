<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216130000 extends AbstractMigration
{
    private const FOURNISSEURS = [
        'Corsair' => 'Atlas Gaming Distribution',
        'ASUS' => 'Atlas Gaming Distribution',
        'AMD' => 'Atlas Gaming Distribution',
        'Samsung' => 'Hexa Mobile Distribution',
        'Logitech' => 'Novatek Pro Distribution',
    ];

    private const PRODUITS = [
        [
            'nom' => 'Corsair 3500X ARGB Blanc',
            'stock' => 8,
            'prix' => '119.99',
            'description' => 'Boîtier ATX blanc avec deux panneaux en verre et trois ventilateurs ARGB de 120 mm.',
            'image' => 'https://m.media-amazon.com/images/I/71W0Eko65bL._AC_SL2000_.jpg',
            'categorie' => 'Boîtier Ordinateur',
            'marque' => 'Corsair',
        ],
        [
            'nom' => 'Corsair 3000D Airflow Noir',
            'stock' => 10,
            'prix' => '79.99',
            'description' => 'Boîtier moyen tour ATX avec façade en maille et espace pour une configuration refroidie par air ou par liquide.',
            'image' => 'https://img.pccomponentes.com/articles/1072/10723267/1629-corsair-3000d-airflow-cristal-templado-usb-30-negra.jpg',
            'categorie' => 'Boîtier Ordinateur',
            'marque' => 'Corsair',
        ],
        [
            'nom' => 'Corsair Vengeance DDR5 64 Go',
            'stock' => 8,
            'prix' => '189.99',
            'description' => 'Deux barrettes DDR5 de 32 Go pour ordinateurs de bureau compatibles, avec dissipateurs bas.',
            'image' => 'https://media2.nbb-cdn.de/images/products/Corsair_Vengeance-DDR5_Top_7fd6.jpg',
            'categorie' => 'RAM',
            'marque' => 'Corsair',
        ],
        [
            'nom' => 'Corsair Dominator Titanium 32 Go',
            'stock' => 6,
            'prix' => '159.99',
            'description' => 'Kit DDR5 de 32 Go avec éclairage RGB, composé de deux barrettes de 16 Go.',
            'image' => 'https://assets.vinhpici.vn/ram-corsair-dominator-titanium-rgb-32gb-2x16gb-ddr5-6000mhz-cmp32gx5m2b6000c30-1.webp',
            'categorie' => 'RAM',
            'marque' => 'Corsair',
        ],
        [
            'nom' => 'ASUS Prime B650-Plus',
            'stock' => 8,
            'prix' => '149.99',
            'description' => 'Carte mère ATX AM5 avec emplacements DDR5 et connecteurs M.2 pour SSD NVMe.',
            'image' => 'https://media.rueducommerce.fr/rd/products/a6a/a6a2fe8ad92f39ccb7bf7ba264668e3ac69c11f1.png',
            'categorie' => 'Carte Mère',
            'marque' => 'ASUS',
        ],
        [
            'nom' => 'ASUS ROG Strix B650E-F WiFi',
            'stock' => 5,
            'prix' => '239.99',
            'description' => 'Carte mère ATX AM5 avec Wi-Fi 6E et PCIe 5.0 pour une configuration Ryzen.',
            'image' => 'https://media.ldlc.com/r1600/ld/products/00/06/24/01/LD0006240119.jpg',
            'categorie' => 'Carte Mère',
            'marque' => 'ASUS',
        ],
        [
            'nom' => 'AMD Ryzen 5 7600',
            'stock' => 12,
            'prix' => '179.99',
            'description' => 'Processeur de bureau AM5 à 6 cœurs et 12 threads, avec circuit graphique intégré.',
            'image' => 'https://product.hstatic.net/1000333506/product/250-9583-cpu-amd-ryzen-5-7600-tray-02_459ebdf8ecc445e0a2788fcf5338596a_1024x1024.jpg',
            'categorie' => 'CPU',
            'marque' => 'AMD',
        ],
        [
            'nom' => 'AMD Ryzen 9 9900X',
            'stock' => 5,
            'prix' => '389.99',
            'description' => 'Processeur AM5 Zen 5 à 12 cœurs et 24 threads, adapté au montage et au multitâche.',
            'image' => 'https://publicapi.solotodo.com/products/265058/picture_file/?height=630&width=1200',
            'categorie' => 'CPU',
            'marque' => 'AMD',
        ],
        [
            'nom' => 'ASUS Dual GeForce RTX 5060',
            'stock' => 7,
            'prix' => '329.99',
            'description' => 'Carte graphique avec 8 Go de mémoire GDDR7 et deux ventilateurs, destinée au jeu en Full HD.',
            'image' => 'https://platincdn.com/3709/pictures/thumb/500X-NIUKU133335_asus-geforce-rtx5060-8gb-dual-oc-gd7-1.jpg',
            'categorie' => 'Carte Graphique',
            'marque' => 'ASUS',
        ],
        [
            'nom' => 'ASUS Prime GeForce RTX 5070',
            'stock' => 5,
            'prix' => '649.99',
            'description' => 'Carte graphique avec 12 Go de GDDR7 et trois ventilateurs, adaptée au jeu en 1440p.',
            'image' => 'https://media.ldlc.com/r1600/ld/products/00/06/21/66/LD0006216616.jpg',
            'categorie' => 'Carte Graphique',
            'marque' => 'ASUS',
        ],
        [
            'nom' => 'Samsung 990 EVO Plus 2 To',
            'stock' => 13,
            'prix' => '159.99',
            'description' => 'SSD interne M.2 NVMe de 2 To pour accélérer le chargement des jeux et des applications.',
            'image' => 'https://images.samsung.com/kdp/goods/2024/09/23/ba37587a-8d8a-4f3f-8e21-f1b93a013371.png',
            'categorie' => 'Stockage',
            'marque' => 'Samsung',
        ],
        [
            'nom' => 'Samsung T9 2 To',
            'stock' => 9,
            'prix' => '189.99',
            'description' => 'SSD externe de 2 To avec connexion USB 3.2 Gen 2×2 pour transférer des fichiers volumineux.',
            'image' => 'https://media.flixcar.com/webp/synd-asset/Samsung-130835564-uk-portable-ssd-t9-mu-pg2t0b-eu-538085498--Download-Source--zoom.png',
            'categorie' => 'Stockage',
            'marque' => 'Samsung',
        ],
        [
            'nom' => 'Corsair MP600 Mini 1 To',
            'stock' => 9,
            'prix' => '104.99',
            'description' => 'SSD NVMe de 1 To au format M.2 2230 pour les appareils compacts compatibles.',
            'image' => 'https://files.pccasegear.com/images/CSSD-F1000GBMP600MN-add2x.jpg',
            'categorie' => 'Stockage',
            'marque' => 'Corsair',
        ],
        [
            'nom' => 'Logitech G Pro X Superlight 2',
            'stock' => 11,
            'prix' => '129.99',
            'description' => 'Souris gaming sans fil légère, dotée d’un capteur optique HERO 2 et rechargeable par USB-C.',
            'image' => 'https://www.maxgaming.fi/bilder/artiklar/28010.jpg?m=1692971556',
            'categorie' => 'Périphériques informatiques',
            'marque' => 'Logitech',
        ],
        [
            'nom' => 'ASUS ProArt PA278QV',
            'stock' => 7,
            'prix' => '239.99',
            'description' => 'Écran IPS de 27 pouces en définition QHD, conçu pour la création et le travail sur plusieurs fenêtres.',
            'image' => 'https://o1p6rxnc0f.tenbytecdn.com/image/cache/catalog/Monitor/ASUS-ProArt-Display-PA278QV-27-inch-Professional-Monitor-1-600x600.jpg',
            'categorie' => 'Périphériques informatiques',
            'marque' => 'ASUS',
        ],
    ];

    public function getDescription(): string
    {
        return 'Ajoute 15 références de composants, stockage et périphériques au catalogue.';
    }

    public function up(Schema $schema): void
    {
        foreach (self::PRODUITS as $produit) {
            $categorie = $this->connection->fetchOne('SELECT MIN(id) FROM categorie WHERE nom = ?', [$produit['categorie']]);
            $marque = $this->connection->fetchOne('SELECT MIN(id) FROM marque WHERE nom = ?', [$produit['marque']]);
            $fournisseur = $this->connection->fetchOne(
                'SELECT id FROM fournisseur WHERE libelle = ?',
                [self::FOURNISSEURS[$produit['marque']]],
            );

            $this->abortIf(!$categorie || !$marque || !$fournisseur, sprintf('Références manquantes pour « %s ».', $produit['nom']));
            $this->abortIf(
                false !== $this->connection->fetchOne('SELECT id FROM produit WHERE nom = ?', [$produit['nom']]),
                sprintf('Le produit « %s » existe déjà.', $produit['nom']),
            );

            $this->addSql(
                'INSERT INTO produit (nom, quantite, prix, description, image_url, categorie_id, marque_id, fournisseur_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $produit['nom'],
                    $produit['stock'],
                    $produit['prix'],
                    $produit['description'],
                    $produit['image'],
                    (int) $categorie,
                    (int) $marque,
                    (int) $fournisseur,
                ],
            );
        }
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Les nouveaux produits peuvent faire partie de commandes ou avoir été modifiés depuis leur ajout.');
    }
}
