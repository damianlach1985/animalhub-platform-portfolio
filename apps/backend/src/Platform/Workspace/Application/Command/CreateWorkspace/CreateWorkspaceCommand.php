<?php

declare(strict_types=1);

namespace App\Platform\Workspace\Application\Command\CreateWorkspace;

use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceType;

final readonly class CreateWorkspaceCommand
{
    public function __construct(
        public WorkspaceId $workspaceId,
        public WorkspaceType $type,
        public string $name,
    ) {
    }
}
