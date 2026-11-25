<?php

declare(strict_types=1);

namespace App\Platform\Workspace\Infrastructure\Persistence\Doctrine\Repository;

use App\Platform\Workspace\Domain\Entity\Workspace;
use App\Platform\Workspace\Domain\Repository\WorkspaceRepository;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineWorkspaceRepository implements WorkspaceRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function save(Workspace $workspace): void
    {
        $this->entityManager->persist($workspace);
    }

    public function findById(WorkspaceId $id): ?Workspace
    {
        return $this->entityManager->find(
            Workspace::class,
            $id
        );
    }
}
