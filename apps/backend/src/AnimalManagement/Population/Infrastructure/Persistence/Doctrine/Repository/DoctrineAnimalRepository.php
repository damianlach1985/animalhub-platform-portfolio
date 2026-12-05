<?php

declare(strict_types=1);

namespace App\AnimalManagement\Population\Infrastructure\Persistence\Doctrine\Repository;

use App\AnimalManagement\Population\Domain\Entity\Animal;
use App\AnimalManagement\Population\Domain\Repository\AnimalRepository;
use App\AnimalManagement\Population\Domain\ValueObject\AnimalId;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;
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

    public function findInWorkspace(WorkspaceId $workspaceId, AnimalId $animalId): ?Animal
    {
        return $this->entityManager->getRepository(Animal::class)->findOneBy([
            'workspaceId' => $workspaceId,
            'id' => $animalId,
        ]);
    }
}
