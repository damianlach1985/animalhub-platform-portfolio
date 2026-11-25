<?php

declare(strict_types=1);

namespace App\Platform\Workspace\Domain\Entity;

use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceType;

final class Workspace
{
    private function __construct(
        private readonly WorkspaceId $id,
        private readonly WorkspaceType $type,
        private string $name,
    ) {
    }

    public static function create(
        WorkspaceId $id,
        WorkspaceType $type,
        string $name,
    ): self {
        $name = trim($name);

        if ($name === '') {
            throw new \InvalidArgumentException(
                'Workspace name cannot be blank.'
            );
        }

        return new self(
            id: $id,
            type: $type,
            name: $name,
        );
    }

    public function id(): WorkspaceId
    {
        return $this->id;
    }

    public function type(): WorkspaceType
    {
        return $this->type;
    }

    public function name(): string
    {
        return $this->name;
    }
}
