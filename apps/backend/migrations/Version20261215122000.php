<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261215122000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store shared animal preview rate limits';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE animal_preview_quota (scope VARCHAR(16) NOT NULL, subject_id UUID NOT NULL, window_start BIGINT NOT NULL, attempts INT NOT NULL, PRIMARY KEY (scope, subject_id))');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE animal_preview_quota');
    }
}
