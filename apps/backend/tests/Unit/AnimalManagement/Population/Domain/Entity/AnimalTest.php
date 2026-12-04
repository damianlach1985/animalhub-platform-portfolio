<?php

declare(strict_types=1);

namespace App\Tests\Unit\AnimalManagement\Population\Domain\Entity;

use App\AnimalManagement\Population\Domain\Entity\Animal;
use App\AnimalManagement\Population\Domain\ValueObject\AnimalId;
use App\AnimalManagement\Population\Domain\ValueObject\AnimalIdentityId;
use App\AnimalManagement\Population\Domain\ValueObject\AnimalRecordStatus;
use App\AnimalManagement\Population\Domain\ValueObject\SpeciesId;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;
use PHPUnit\Framework\TestCase;

final class AnimalTest extends TestCase
{
    private const string ANIMAL_ID =
        '019b18a0-17e7-7ae0-8c2e-25caf5a88bb3';

    private const string IDENTITY_ID =
        '019b18a0-17e7-7ae0-8c2e-25caf5a88bb6';

    private const string WORKSPACE_ID =
        '019b18a0-17e7-7ae0-8c2e-25caf5a88bb4';

    private const string SPECIES_ID =
        '019b18a0-17e7-7ae0-8c2e-25caf5a88bb5';

    public function testRegistersAnimal(): void
    {
        $animalId = AnimalId::fromString(self::ANIMAL_ID);
        $identityId = AnimalIdentityId::fromString(self::IDENTITY_ID);
        $workspaceId = WorkspaceId::fromString(self::WORKSPACE_ID);
        $speciesId = SpeciesId::fromString(self::SPECIES_ID);

        $animal = Animal::register(
            id: $animalId,
            identityId: $identityId,
            workspaceId: $workspaceId,
            speciesId: $speciesId,
            name: 'Azazel',
        );

        self::assertSame($animalId, $animal->id());
        self::assertSame($identityId, $animal->identityId());
        self::assertSame(AnimalRecordStatus::ACTIVE, $animal->status());
        self::assertSame($workspaceId, $animal->workspaceId());
        self::assertSame($speciesId, $animal->speciesId());
        self::assertSame('Azazel', $animal->name());
    }

    public function testRegistersAnimalWithoutName(): void
    {
        $animal = Animal::register(
            id: AnimalId::fromString(self::ANIMAL_ID),
            identityId: AnimalIdentityId::fromString(self::IDENTITY_ID),
            workspaceId: WorkspaceId::fromString(self::WORKSPACE_ID),
            speciesId: SpeciesId::fromString(self::SPECIES_ID),
        );

        self::assertNull($animal->name());
    }

    public function testTrimsAnimalName(): void
    {
        $animal = Animal::register(
            id: AnimalId::fromString(self::ANIMAL_ID),
            identityId: AnimalIdentityId::fromString(self::IDENTITY_ID),
            workspaceId: WorkspaceId::fromString(self::WORKSPACE_ID),
            speciesId: SpeciesId::fromString(self::SPECIES_ID),
            name: '  Azazel  ',
        );

        self::assertSame('Azazel', $animal->name());
    }

    public function testRejectsBlankAnimalName(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Animal::register(
            id: AnimalId::fromString(self::ANIMAL_ID),
            identityId: AnimalIdentityId::fromString(self::IDENTITY_ID),
            workspaceId: WorkspaceId::fromString(self::WORKSPACE_ID),
            speciesId: SpeciesId::fromString(self::SPECIES_ID),
            name: '   ',
        );
    }
}
