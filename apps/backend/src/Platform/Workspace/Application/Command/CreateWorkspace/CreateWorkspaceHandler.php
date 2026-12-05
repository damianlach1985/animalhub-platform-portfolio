<?php


declare(strict_types=1);

namespace App\Platform\Workspace\Application\Command\CreateWorkspace;

use App\Platform\Workspace\Domain\Entity\Workspace;
use App\Platform\Workspace\Domain\Repository\WorkspaceRepository;
use App\Shared\Application\CommandHandler;

final readonly class CreateWorkspaceHandler implements CommandHandler
{
    public function __construct(
        private WorkspaceRepository $workspaceRepository,
    )
    {
    }

    public function __invoke(CreateWorkspaceCommand $command): Workspace
    {
        $workspace = Workspace::create(
            id: $command->workspaceId,
            type: $command->type,
            name: $command->name,
        );

        $this->workspaceRepository->save($workspace);

        return $workspace;
    }
}
