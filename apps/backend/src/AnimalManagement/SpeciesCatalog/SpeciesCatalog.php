<?php

declare(strict_types=1);

namespace App\AnimalManagement\SpeciesCatalog;

use Doctrine\DBAL\Connection;

final readonly class SpeciesCatalog
{
    public function __construct(private Connection $connection)
    {
    }

    /** @return list<array{id: string, polishName: string, scientificName: string}> */
    public function selectable(): array
    {
        return $this->connection->fetchAllAssociative(
            'SELECT id, polish_name AS "polishName", scientific_name AS "scientificName"
             FROM species WHERE scientific_name IS NOT NULL ORDER BY polish_name, id',
        );
    }

    public function isSelectable(string $id): bool
    {
        return false !== $this->connection->fetchOne(
            'SELECT 1 FROM species WHERE id = :id AND scientific_name IS NOT NULL',
            ['id' => $id],
        );
    }
}
