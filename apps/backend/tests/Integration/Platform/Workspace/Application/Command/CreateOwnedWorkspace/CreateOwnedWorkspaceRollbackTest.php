<?php

declare(strict_types=1);

namespace App\Tests\Integration\Platform\Workspace\Application\Command\CreateOwnedWorkspace;

use App\Platform\Identity\Infrastructure\Security\User;
use App\Platform\Workspace\Application\Command\CreateOwnedWorkspace\CreateOwnedWorkspaceCommand;
use App\Platform\Workspace\Application\Command\CreateWorkspace\CreateWorkspaceCommand;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceType;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Uid\Uuid;

final class CreateOwnedWorkspaceRollbackTest extends KernelTestCase
{
    public function testMembershipInsertFailureRollsBackWorkspace(): void
    {
        self::bootKernel();
        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $connection = $entityManager->getConnection();
        self::assertSame('animalhub_test', $connection->fetchOne('SELECT current_database()'));

        $workspaceId = WorkspaceId::fromString(Uuid::v7()->toRfc4122());
        $userId = Uuid::v7()->toRfc4122();
        $user = new User($userId, $userId.'@example.test');

        try {
            $entityManager->persist($user);
            $entityManager->flush();

            // Simulate a user deleted after authentication while Doctrine still manages the user.
            self::assertSame(1, (int) $connection->delete('users', ['id' => $userId]));

            $bus = $container->get(MessageBusInterface::class);
            try {
                $bus->dispatch(new CreateOwnedWorkspaceCommand(
                    new CreateWorkspaceCommand($workspaceId, WorkspaceType::PERSONAL, 'Rollback workspace'),
                    $user,
                ));
                self::fail('PostgreSQL accepted a membership for a deleted user.');
            } catch (ForeignKeyConstraintViolationException $exception) {
                self::assertStringContainsString('memberships', $exception->getMessage());
                self::assertStringContainsString($userId, $exception->getMessage());
            }

            self::assertFalse($connection->isTransactionActive());
            self::assertFalse($connection->fetchOne('SELECT 1 FROM workspaces WHERE id = ?', [$workspaceId->value()]));
            self::assertFalse($connection->fetchOne('SELECT 1 FROM memberships WHERE workspace_id = ?', [$workspaceId->value()]));
        } finally {
            $connection->delete('memberships', ['workspace_id' => $workspaceId->value()]);
            $connection->delete('workspaces', ['id' => $workspaceId->value()]);
            $connection->delete('users', ['id' => $userId]);
        }
    }
}
