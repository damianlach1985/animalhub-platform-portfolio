<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261204173025 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create local users and workspace memberships';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE memberships (role VARCHAR(16) NOT NULL, workspace_id UUID NOT NULL, user_id UUID NOT NULL, PRIMARY KEY (workspace_id, user_id))');
        $this->addSql('CREATE INDEX IDX_865A477682D40A1F ON memberships (workspace_id)');
        $this->addSql('CREATE INDEX IDX_865A4776A76ED395 ON memberships (user_id)');
        $this->addSql('CREATE TABLE users (email VARCHAR(254) NOT NULL, password VARCHAR(255) NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_1483A5E9E7927C74 ON users (email)');
        $this->addSql('ALTER TABLE memberships ADD CONSTRAINT FK_865A477682D40A1F FOREIGN KEY (workspace_id) REFERENCES workspaces (id)');
        $this->addSql('ALTER TABLE memberships ADD CONSTRAINT FK_865A4776A76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE memberships DROP CONSTRAINT FK_865A477682D40A1F');
        $this->addSql('ALTER TABLE memberships DROP CONSTRAINT FK_865A4776A76ED395');
        $this->addSql('DROP TABLE memberships');
        $this->addSql('DROP TABLE users');
    }
}
