<?php

declare(strict_types=1);

namespace App\Tests\Unit\AnimalManagement\Population\Application\Command\RegisterAnimal;

use App\AnimalManagement\Population\Application\Command\RegisterAnimal\RegisterAnimalCommand;
use App\AnimalManagement\Population\Application\Command\RegisterAnimal\RegisterAnimalHandler;
use App\AnimalManagement\Population\Domain\Entity\Animal;
use App\AnimalManagement\Population\Domain\Repository\AnimalRepository;
use App\AnimalManagement\Population\Domain\ValueObject\AnimalId;
use App\AnimalManagement\Population\Domain\ValueObject\AnimalIdentityId;
use App\AnimalManagement\Population\Domain\ValueObject\AnimalRecordStatus;
use App\AnimalManagement\Population\Domain\ValueObject\SpeciesId;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;
use PHPUnit\Framework\TestCase;

final class RegisterAnimalHandlerTest extends TestCase
{
    public function testRegistersAndSavesAnimal(): void
    {
        $animalId = AnimalId::fromString(
            '019b18a0-17e7-7ae0-8c2e-25caf5a88bb3'
        );

        $identityId = AnimalIdentityId::fromString(
            '019b18a0-17e7-7ae0-8c2e-25caf5a88bb6'
        );

        $workspaceId = WorkspaceId::fromString(
            '019b18a0-17e7-7ae0-8c2e-25caf5a88bb4'
        );

        $speciesId = SpeciesId::fromString(
            '019b18a0-17e7-7ae0-8c2e-25caf5a88bb5'
        );

        $animalRepository = $this->createMock(
            AnimalRepository::class
        );

        $animalRepository
            ->expects(self::once())
            ->method('save')
            ->with(
                self::callback(
                    static fn (Animal $animal): bool =>
                        $animal->id()->equals($animalId)
                        && $animal->identityId()->equals($identityId)
                        && $animal->status() === AnimalRecordStatus::ACTIVE
                        && $animal->workspaceId()->equals($workspaceId)
                        && $animal->speciesId()->equals($speciesId)
                        && $animal->name() === 'Azazel'
                )
            );

        $handler = new RegisterAnimalHandler(
            $animalRepository
        );

        $command = new RegisterAnimalCommand(
            animalId: $animalId,
            identityId: $identityId,
            workspaceId: $workspaceId,
            speciesId: $speciesId,
            name: 'Azazel',
        );

        $handler($command);
    }

    public function testDoesNotSaveAnimalWithBlankName(): void
    {
        $animalId = AnimalId::fromString(
            '019b18a0-17e7-7ae0-8c2e-25caf5a88bb3'
        );

        $identityId = AnimalIdentityId::fromString(
            '019b18a0-17e7-7ae0-8c2e-25caf5a88bb6'
        );

        $workspaceId = WorkspaceId::fromString(
            '019b18a0-17e7-7ae0-8c2e-25caf5a88bb4'
        );

        $speciesId = SpeciesId::fromString(
            '019b18a0-17e7-7ae0-8c2e-25caf5a88bb5'
        );

        $animalRepository = $this->createMock(
            AnimalRepository::class
        );

        $animalRepository
            ->expects(self::never())
            ->method('save');

        $handler = new RegisterAnimalHandler(
            $animalRepository
        );

        $command = new RegisterAnimalCommand(
            animalId: $animalId,
            identityId: $identityId,
            workspaceId: $workspaceId,
            speciesId: $speciesId,
            name: '   ',
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Animal name cannot be blank.'
        );

        $handler($command);
    }
}
