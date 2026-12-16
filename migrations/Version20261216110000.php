<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216110000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute les fournisseurs, leurs liens avec les produits et les commandes de réapprovisionnement.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE commande_reapprovisionnement (id INT AUTO_INCREMENT NOT NULL, lignes JSON NOT NULL, cree_le DATETIME NOT NULL, fournisseur_id INT NOT NULL, INDEX IDX_829CFC670C757F (fournisseur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE fournisseur (id INT AUTO_INCREMENT NOT NULL, libelle VARCHAR(150) NOT NULL, UNIQUE INDEX UNIQ_369ECA32A4D60759 (libelle), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE commande_reapprovisionnement ADD CONSTRAINT FK_829CFC670C757F FOREIGN KEY (fournisseur_id) REFERENCES fournisseur (id)');
        $this->addSql('ALTER TABLE produit ADD fournisseur_id INT DEFAULT NULL');
        $this->addSql('CREATE INDEX IDX_29A5EC27670C757F ON produit (fournisseur_id)');
        $this->addSql('ALTER TABLE produit ADD CONSTRAINT FK_29A5EC27670C757F FOREIGN KEY (fournisseur_id) REFERENCES fournisseur (id) ON DELETE SET NULL');

        $fournisseurs = [
            'Hexa Mobile Distribution' => ['Apple', 'Samsung'],
            'Atlas Gaming Distribution' => ['ASUS', 'Nintendo', 'NVIDIA', 'AMD', 'Corsair'],
            'Sonorix Distribution' => ['Sony', 'JBL'],
            'Novatek Pro Distribution' => ['Logitech'],
        ];

        foreach ($fournisseurs as $libelle => $marques) {
            $this->addSql('INSERT INTO fournisseur (libelle) VALUES (?)', [$libelle]);
            $placeholders = implode(', ', array_fill(0, count($marques), '?'));
            $this->addSql(
                "UPDATE produit SET fournisseur_id = (SELECT id FROM fournisseur WHERE libelle = ?) WHERE marque_id IN (SELECT id FROM marque WHERE nom IN ($placeholders))",
                [$libelle, ...$marques],
            );
        }

        $this->addSql(
            'UPDATE produit SET fournisseur_id = (SELECT id FROM fournisseur WHERE libelle = ?) WHERE fournisseur_id IS NULL',
            ['Novatek Pro Distribution'],
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE commande_reapprovisionnement DROP FOREIGN KEY FK_829CFC670C757F');
        $this->addSql('DROP TABLE commande_reapprovisionnement');
        $this->addSql('ALTER TABLE produit DROP FOREIGN KEY FK_29A5EC27670C757F');
        $this->addSql('DROP INDEX IDX_29A5EC27670C757F ON produit');
        $this->addSql('ALTER TABLE produit DROP fournisseur_id');
        $this->addSql('DROP TABLE fournisseur');
    }
}
