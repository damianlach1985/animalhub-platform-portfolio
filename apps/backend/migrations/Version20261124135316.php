<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261124135316 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add animals table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE animals (workspace_id UUID NOT NULL, species_id UUID NOT NULL, name VARCHAR(255) DEFAULT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_animals_workspace_id ON animals (workspace_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE animals');
    }
}
