<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261204142723 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add animals_active_identity field';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE animals ADD identity_id UUID NOT NULL');
        $this->addSql('ALTER TABLE animals ADD status VARCHAR(32) NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX uniq_animals_active_identity ON animals (identity_id) WHERE (status = \'active\')');
        $this->addSql('CREATE UNIQUE INDEX uniq_animals_workspace_id_id ON animals (workspace_id, id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX uniq_animals_active_identity');
        $this->addSql('DROP INDEX uniq_animals_workspace_id_id');
        $this->addSql('ALTER TABLE animals DROP identity_id');
        $this->addSql('ALTER TABLE animals DROP status');
    }
}
