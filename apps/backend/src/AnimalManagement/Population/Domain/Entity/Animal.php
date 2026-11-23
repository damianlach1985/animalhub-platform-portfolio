<?php

declare(strict_types=1);

namespace App\AnimalManagement\Population\Domain\Entity;

use App\AnimalManagement\Population\Domain\ValueObject\AnimalId;
use App\AnimalManagement\Population\Domain\ValueObject\SpeciesId;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;

final class Animal
{
    private function __construct(
        private readonly AnimalId $id,
        private readonly WorkspaceId $workspaceId,
        private readonly SpeciesId $speciesId,
        private ?string $name,
    ) {
    }

    public static function register(
        AnimalId $id,
        WorkspaceId $workspaceId,
        SpeciesId $speciesId,
        ?string $name = null,
    ): self {
        if ($name !== null) {
            $name = trim($name);

            if ($name === '') {
                throw new \InvalidArgumentException(
                    'Animal name cannot be blank.'
                );
            }
        }

        return new self(
            id: $id,
            workspaceId: $workspaceId,
            speciesId: $speciesId,
            name: $name,
        );
    }

    public function id(): AnimalId
    {
        return $this->id;
    }

    public function workspaceId(): WorkspaceId
    {
        return $this->workspaceId;
    }

    public function speciesId(): SpeciesId
    {
        return $this->speciesId;
    }

    public function name(): ?string
    {
        return $this->name;
    }
}
