<?php

declare(strict_types=1);

namespace App\Tests\Integration\Platform\Workspace\Infrastructure\Persistence\Doctrine;

use App\Platform\Workspace\Domain\Entity\Workspace;
use App\Platform\Workspace\Domain\Repository\WorkspaceRepository;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use App\Platform\Workspace\Infrastructure\Persistence\Doctrine\Repository\DoctrineWorkspaceRepository;

final class DoctrineWorkspaceRepositoryTest extends KernelTestCase
{
    public function testSavesAndFindsWorkspace(): void
    {
        self::bootKernel();

        $container = self::getContainer();

        $entityManager = $container->get(
            EntityManagerInterface::class
        );

        $repository = new DoctrineWorkspaceRepository(
            $entityManager
        );

        $connection = $entityManager->getConnection();

        self::assertSame(
            'animalhub_test',
            $connection->fetchOne('SELECT current_database()')
        );

        $workspaceId = WorkspaceId::fromString(
            '019b18a0-17e7-7ae0-8c2e-25caf5a88bb4'
        );

        $workspace = Workspace::create(
            id: $workspaceId,
            type: WorkspaceType::ORGANIZATION,
            name: 'Fundacja AnimalHub',
        );

        $connection->beginTransaction();

        try {
            $repository->save($workspace);

            $entityManager->flush();
            $entityManager->clear();

            $loaded = $repository->findById($workspaceId);

            self::assertInstanceOf(
                Workspace::class,
                $loaded
            );

            self::assertTrue(
                $loaded->id()->equals($workspaceId)
            );

            self::assertSame(
                WorkspaceType::ORGANIZATION,
                $loaded->type()
            );

            self::assertSame(
                'Fundacja AnimalHub',
                $loaded->name()
            );
        } finally {
            $entityManager->clear();

            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
        }
    }
}
