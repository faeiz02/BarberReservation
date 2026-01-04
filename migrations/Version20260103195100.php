<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260103195100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add photo column to barber table';
    }

    public function up(Schema $schema): void
    {
        // Add photo column to barber table
        $this->addSql('ALTER TABLE barber ADD photo VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // Remove photo column from barber table
        $this->addSql('ALTER TABLE barber DROP COLUMN photo');
    }
}


