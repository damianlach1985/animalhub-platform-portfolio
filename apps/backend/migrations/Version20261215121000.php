<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261215121000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Make animal species optional and clear the known demo identifier';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE animals ALTER COLUMN species_id DROP NOT NULL');
        $this->addSql("UPDATE animals SET species_id = NULL WHERE species_id = '019b18a0-17e7-7ae0-8c2e-25caf5a88bb5'");
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Optional species cannot be distinguished from converted demo values.');
    }
}
