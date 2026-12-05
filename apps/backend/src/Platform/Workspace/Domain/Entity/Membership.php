<?php

declare(strict_types=1);

namespace App\Platform\Workspace\Domain\Entity;

use App\Platform\Identity\Infrastructure\Security\User;
use App\Platform\Workspace\Domain\ValueObject\MembershipRole;

final class Membership
{
    public function __construct(
        private readonly Workspace $workspace,
        private readonly User $user,
        private readonly MembershipRole $role,
    ) {
    }

    public function role(): MembershipRole
    {
        return $this->role;
    }
}
