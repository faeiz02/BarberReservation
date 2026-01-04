<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260103200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create unavailability table for barber unavailable periods';
    }

    public function up(Schema $schema): void
    {
        // Create unavailability table
        $this->addSql('CREATE TABLE unavailability (
            id INT AUTO_INCREMENT NOT NULL,
            barber_id INT NOT NULL,
            start_time DATETIME NOT NULL,
            end_time DATETIME NOT NULL,
            reason VARCHAR(255) DEFAULT NULL,
            INDEX IDX_unavailability_barber (barber_id),
            PRIMARY KEY (id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');

        // Add foreign key
        $this->addSql('ALTER TABLE unavailability ADD CONSTRAINT FK_unavailability_barber FOREIGN KEY (barber_id) REFERENCES barber (id)');
    }

    public function down(Schema $schema): void
    {
        // Drop unavailability table
        $this->addSql('ALTER TABLE unavailability DROP FOREIGN KEY FK_unavailability_barber');
        $this->addSql('DROP TABLE unavailability');
    }
}


