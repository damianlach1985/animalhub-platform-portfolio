<?php

declare(strict_types=1);

namespace App\AnimalManagement\Population\Infrastructure\Persistence\Doctrine\Repository;

use App\AnimalManagement\Population\Domain\Entity\Animal;
use App\AnimalManagement\Population\Domain\Repository\AnimalRepository;
use App\AnimalManagement\Population\Domain\ValueObject\AnimalId;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineAnimalRepository implements AnimalRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function save(Animal $animal): void
    {
        $this->entityManager->persist($animal);
    }

    /** @return list<array{id: string, name: string|null, speciesId: string|null, status: string}> */
    public function listInWorkspace(WorkspaceId $workspaceId, int $limit, int $offset): array
    {
        return $this->entityManager->getConnection()->fetchAllAssociative(
            'SELECT id, name, species_id AS "speciesId", status
             FROM animals
             WHERE workspace_id = :workspace
             ORDER BY id DESC
             LIMIT :limit OFFSET :offset',
            ['workspace' => $workspaceId->value(), 'limit' => $limit, 'offset' => $offset],
            ['limit' => ParameterType::INTEGER, 'offset' => ParameterType::INTEGER],
        );
    }

    public function findInWorkspace(WorkspaceId $workspaceId, AnimalId $animalId): ?Animal
    {
        return $this->entityManager->getRepository(Animal::class)->findOneBy([
            'workspaceId' => $workspaceId,
            'id' => $animalId,
        ]);
    }
}
