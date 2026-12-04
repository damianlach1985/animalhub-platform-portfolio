<?php

declare(strict_types=1);

namespace App\AnimalManagement\Population\Application\Command\RegisterAnimal;

use App\AnimalManagement\Population\Domain\Entity\Animal;
use App\AnimalManagement\Population\Domain\Repository\AnimalRepository;
use App\Shared\Application\CommandHandler;

final readonly class RegisterAnimalHandler implements CommandHandler
{
    public function __construct(
        private AnimalRepository $animalRepository,
    ) {
    }

    public function __invoke(RegisterAnimalCommand $command): void
    {
        $animal = Animal::register(
            id: $command->animalId,
            identityId: $command->identityId,
            workspaceId: $command->workspaceId,
            speciesId: $command->speciesId,
            name: $command->name,
        );


        $this->animalRepository->save($animal);
    }
}
