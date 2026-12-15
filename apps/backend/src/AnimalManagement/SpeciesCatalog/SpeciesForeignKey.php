<?php

declare(strict_types=1);

namespace App\AnimalManagement\SpeciesCatalog;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Tools\Event\GenerateSchemaEventArgs;
use Doctrine\ORM\Tools\ToolEvents;

#[AsDoctrineListener(event: ToolEvents::postGenerateSchema)]
final class SpeciesForeignKey
{
    public function postGenerateSchema(GenerateSchemaEventArgs $event): void
    {
        $schema = $event->getSchema();
        if (!$schema->hasTable('animals') || !$schema->hasTable('species')) {
            return;
        }

        // Population persists a scalar SpeciesId across the catalog boundary.
        $animals = $schema->getTable('animals');
        $animals->addIndex(['species_id'], 'idx_animals_species_id');
        $animals->addForeignKeyConstraint('species', ['species_id'], ['id'], [], 'fk_animals_species');
    }
}
