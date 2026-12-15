<?php

declare(strict_types=1);

namespace App\AnimalManagement\Population\Domain\Entity;

use App\AnimalManagement\Population\Domain\ValueObject\AnimalId;
use App\AnimalManagement\Population\Domain\ValueObject\AnimalIdentityId;
use App\AnimalManagement\Population\Domain\ValueObject\AnimalRecordStatus;
use App\AnimalManagement\Population\Domain\ValueObject\SpeciesId;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;

final class Animal
{
    private function __construct(
        private readonly AnimalId $id,
        private readonly AnimalIdentityId $identityId,
        private readonly WorkspaceId $workspaceId,
        private readonly ?SpeciesId $speciesId,
        private AnimalRecordStatus $status,
        private ?string $name,
    ) {
    }

    public static function register(
        AnimalId $id,
        AnimalIdentityId $identityId,
        WorkspaceId $workspaceId,
        ?SpeciesId $speciesId,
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
            identityId: $identityId,
            workspaceId: $workspaceId,
            speciesId: $speciesId,
            status: AnimalRecordStatus::ACTIVE,
            name: $name,
        );
    }

    public function id(): AnimalId
    {
        return $this->id;
    }

    public function identityId(): AnimalIdentityId
    {
        return $this->identityId;
    }

    public function workspaceId(): WorkspaceId
    {
        return $this->workspaceId;
    }

    public function speciesId(): ?SpeciesId
    {
        return $this->speciesId;
    }

    public function status(): AnimalRecordStatus
    {
        return $this->status;
    }

    public function name(): ?string
    {
        return $this->name;
    }
}
