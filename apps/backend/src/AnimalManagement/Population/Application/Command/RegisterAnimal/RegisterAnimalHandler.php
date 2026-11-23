<?php

declare(strict_types=1);

namespace App\AnimalManagement\Population\Application\Command\RegisterAnimal;

use App\AnimalManagement\Population\Application\Port\AnimalIdGenerator;
use App\AnimalManagement\Population\Domain\Repository\AnimalRepository;
use App\AnimalManagement\Population\Domain\ValueObject\AnimalId;
use App\AnimalManagement\Population\Domain\Entity\Animal;

final readonly class RegisterAnimalHandler
{
    public function __construct(
        private AnimalRepository $animalRepository,
        private AnimalIdGenerator $animalIdGenerator,
    ) {
    }

    public function __invoke(RegisterAnimalCommand $command): AnimalId
    {
        $animal = Animal::register(
            id: $this->animalIdGenerator->generate(),
            workspaceId: $command->workspaceId,
            speciesId: $command->speciesId,
            name: $command->name,
        );

        $this->animalRepository->save($animal);

        return $animal->id();
    }
}
