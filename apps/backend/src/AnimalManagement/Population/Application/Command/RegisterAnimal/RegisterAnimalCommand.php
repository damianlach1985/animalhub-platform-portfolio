<?php

declare(strict_types=1);

namespace App\AnimalManagement\Population\Application\Command\RegisterAnimal;

use App\AnimalManagement\Population\Domain\ValueObject\AnimalId;
use App\AnimalManagement\Population\Domain\ValueObject\AnimalIdentityId;
use App\AnimalManagement\Population\Domain\ValueObject\SpeciesId;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;

final readonly class RegisterAnimalCommand
{
    public function __construct(
        public AnimalId $animalId,
        public AnimalIdentityId $identityId,
        public WorkspaceId $workspaceId,
        public ?SpeciesId $speciesId,
        public ?string $name = null,
    ) {
    }
}

