<?php

declare(strict_types=1);

namespace App\Platform\Workspace\Domain\ValueObject;

enum MembershipRole: string
{
    case OWNER = 'OWNER';
    case EDITOR = 'EDITOR';
    case VIEWER = 'VIEWER';

    public function canRegisterAnimals(): bool
    {
        return match ($this) {
            self::OWNER, self::EDITOR => true,
            self::VIEWER => false,
        };
    }
}
