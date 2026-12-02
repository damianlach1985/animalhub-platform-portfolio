<?php

declare(strict_types=1);

namespace App\Tests\Unit\Platform\Workspace\Application\Command\CreateWorkspace;

use App\Platform\Workspace\Application\Command\CreateWorkspace\CreateWorkspaceCommand;
use App\Platform\Workspace\Application\Command\CreateWorkspace\CreateWorkspaceHandler;
use App\Platform\Workspace\Domain\Entity\Workspace;
use App\Platform\Workspace\Domain\Repository\WorkspaceRepository;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceType;
use PHPUnit\Framework\TestCase;

final class CreateWorkspaceHandlerTest extends TestCase
{
    public function testCreatesAndSavesWorkspace(): void
    {
        $workspaceId = WorkspaceId::fromString(
            '019b18a0-17e7-7ae0-8c2e-25caf5a88bb4'
        );

        $repository = $this->createMock(
            WorkspaceRepository::class
        );

        $repository
            ->expects(self::once())
            ->method('save')
            ->with(self::callback(
                static fn (Workspace $workspace): bool =>
                    $workspace->id()->equals($workspaceId)
                    && $workspace->type() === WorkspaceType::PERSONAL
                    && $workspace->name() === 'Moje zwierzęta'
            ));

        $handler = new CreateWorkspaceHandler($repository);

        $handler(new CreateWorkspaceCommand(
            workspaceId: $workspaceId,
            type: WorkspaceType::PERSONAL,
            name: '  Moje zwierzęta  ',
        ));
    }

    public function testDoesNotSaveWorkspaceWithBlankName(): void
    {
        $repository = $this->createMock(
            WorkspaceRepository::class
        );

        $repository
            ->expects(self::never())
            ->method('save');

        $handler = new CreateWorkspaceHandler($repository);

        $command = new CreateWorkspaceCommand(
            workspaceId: WorkspaceId::fromString(
                '019b18a0-17e7-7ae0-8c2e-25caf5a88bb4'
            ),
            type: WorkspaceType::PERSONAL,
            name: '   ',
        );

        $this->expectException(
            \InvalidArgumentException::class
        );

        $handler($command);
    }
}
