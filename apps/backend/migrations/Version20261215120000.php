<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261215120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add a species catalog and preserve existing species identifiers as historical entries';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE species (id UUID NOT NULL PRIMARY KEY, polish_name VARCHAR(255) NOT NULL, scientific_name VARCHAR(255) DEFAULT NULL)');
        $this->addSql('LOCK TABLE animals IN SHARE ROW EXCLUSIVE MODE');
        $this->addSql(<<<'SQL'
            INSERT INTO species (id, polish_name, scientific_name)
            SELECT DISTINCT species_id, 'Gatunek nieustalony', NULL FROM animals
            UNION
            SELECT '019b18a0-17e7-7ae0-8c2e-25caf5a88bb5'::UUID, 'Gatunek nieustalony', NULL
            SQL);
        // Historical identifiers win even if an existing ID collides with a seed.
        $this->addSql(<<<'SQL'
            INSERT INTO species (id, polish_name, scientific_name) VALUES
                ('019b2000-0000-7000-8000-000000000001', 'Pyton królewski', 'Python regius'),
                ('019b2000-0000-7000-8000-000000000002', 'Gekon lamparci', 'Eublepharis macularius')
            ON CONFLICT (id) DO NOTHING
            SQL);
        $this->addSql('CREATE INDEX idx_animals_species_id ON animals (species_id)');
        $this->addSql('ALTER TABLE animals ADD CONSTRAINT fk_animals_species FOREIGN KEY (species_id) REFERENCES species (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE animals DROP CONSTRAINT fk_animals_species');
        $this->addSql('DROP INDEX idx_animals_species_id');
        $this->addSql('DROP TABLE species');
    }
}
