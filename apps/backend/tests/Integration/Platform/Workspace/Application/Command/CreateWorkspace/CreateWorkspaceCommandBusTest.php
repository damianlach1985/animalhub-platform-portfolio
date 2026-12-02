<?php

declare(strict_types=1);

namespace App\Tests\Integration\Platform\Workspace\Application\Command\CreateWorkspace;

use App\Platform\Workspace\Application\Command\CreateWorkspace\CreateWorkspaceCommand;
use App\Platform\Workspace\Domain\Entity\Workspace;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Uid\Uuid;

final class CreateWorkspaceCommandBusTest extends KernelTestCase
{
    public function testCommandBusCommitsWorkspace(): void
    {
        self::bootKernel();

        $container = self::getContainer();

        $entityManager = $container->get(
            EntityManagerInterface::class
        );

        $connection = $entityManager->getConnection();

        self::assertSame(
            'animalhub_test',
            $connection->fetchOne('SELECT current_database()')
        );

        $bus = $container->get(MessageBusInterface::class);

        $workspaceId = WorkspaceId::fromString(
            (string) Uuid::v7()
        );

        $command = new CreateWorkspaceCommand(
            workspaceId: $workspaceId,
            type: WorkspaceType::ORGANIZATION,
            name: 'Fundacja AnimalHub',
        );

        self::assertFalse($connection->isTransactionActive());

        try {
            // Handler i transakcja obsługiwane przez Messenger.
            $bus->dispatch($command);

            self::assertFalse($connection->isTransactionActive());

            $entityManager->clear();

            $workspace = $entityManager->find(
                Workspace::class,
                $workspaceId
            );

            self::assertInstanceOf(
                Workspace::class,
                $workspace
            );

            self::assertTrue(
                $workspace->id()->equals($workspaceId)
            );

            self::assertSame(
                WorkspaceType::ORGANIZATION,
                $workspace->type()
            );

            self::assertSame(
                'Fundacja AnimalHub',
                $workspace->name()
            );
        } finally {
            $entityManager->clear();

            // Sprzątanie po teście rzeczywistego COMMIT.
            $connection->executeStatement(
                'DELETE FROM workspaces WHERE id = :id',
                ['id' => $workspaceId->value()]
            );
        }
    }
}
