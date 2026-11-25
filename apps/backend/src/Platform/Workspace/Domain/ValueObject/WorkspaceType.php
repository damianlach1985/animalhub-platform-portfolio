<?php

declare(strict_types=1);

namespace App\Platform\Workspace\Domain\ValueObject;

enum WorkspaceType: string
{
    case PERSONAL = 'personal';
    case ORGANIZATION = 'organization';
}
