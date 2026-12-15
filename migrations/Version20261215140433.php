<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Sessions de paiement Stripe.
 */
final class Version20261215140433 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE paiement (statut VARCHAR(16) NOT NULL, session_id VARCHAR(191) NOT NULL, quantites JSON NOT NULL, centimes INT NOT NULL, utilisateur_id INT NOT NULL, INDEX IDX_B1DC7A1EFB88E14F (utilisateur_id), PRIMARY KEY (session_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE paiement ADD CONSTRAINT FK_B1DC7A1EFB88E14F FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id)');

    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE paiement DROP FOREIGN KEY FK_B1DC7A1EFB88E14F');
        $this->addSql('DROP TABLE paiement');

    }
}
