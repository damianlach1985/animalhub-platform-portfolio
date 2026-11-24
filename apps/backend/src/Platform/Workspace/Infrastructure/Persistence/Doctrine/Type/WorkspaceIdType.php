<?php

namespace App\Platform\Workspace\Infrastructure\Persistence\Doctrine\Type;

use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;
use App\Shared\Infrastructure\Persistence\Doctrine\Type\AbstractUuidIdentifierType;

final class WorkspaceIdType extends AbstractUuidIdentifierType
{
    protected function identifierClass(): string
    {
        return WorkspaceId::class;
    }
}



