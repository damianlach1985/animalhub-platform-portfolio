<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;


final class Version20261125182537 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add workspaces table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE workspaces (type VARCHAR(32) NOT NULL, name TEXT NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE workspaces');
    }
}
