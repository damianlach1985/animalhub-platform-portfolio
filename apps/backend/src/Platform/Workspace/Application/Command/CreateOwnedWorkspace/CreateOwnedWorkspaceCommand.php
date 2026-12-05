<?php

declare(strict_types=1);

namespace App\Platform\Workspace\Application\Command\CreateOwnedWorkspace;

use App\Platform\Identity\Infrastructure\Security\User;
use App\Platform\Workspace\Application\Command\CreateWorkspace\CreateWorkspaceCommand;

final readonly class CreateOwnedWorkspaceCommand
{
    public function __construct(
        public CreateWorkspaceCommand $workspace,
        public User $owner,
    ) {
    }
}
