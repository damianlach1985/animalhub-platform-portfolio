<?php

declare(strict_types=1);

namespace App\Platform\Workspace\Domain\Repository;

use App\Platform\Workspace\Domain\Entity\Workspace;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;

interface WorkspaceRepository
{
    public function save(Workspace $workspace): void;

    public function findById(WorkspaceId $id): ?Workspace;
}
