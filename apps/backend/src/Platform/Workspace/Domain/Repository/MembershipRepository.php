<?php

declare(strict_types=1);

namespace App\Platform\Workspace\Domain\Repository;

use App\Platform\Workspace\Domain\Entity\Membership;
use App\Platform\Workspace\Domain\ValueObject\MembershipRole;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;

interface MembershipRepository
{
    public function save(Membership $membership): void;

    /** @return list<array{id: string, name: string, type: string, role: string}> */
    public function workspacesForUser(string $userId): array;

    public function roleFor(WorkspaceId $workspaceId, string $userId): ?MembershipRole;
}
