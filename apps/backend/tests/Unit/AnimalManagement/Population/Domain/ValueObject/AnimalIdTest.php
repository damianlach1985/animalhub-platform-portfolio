<?php

declare(strict_types=1);

namespace App\Tests\Unit\AnimalManagement\Population\Domain\ValueObject;

use App\AnimalManagement\Population\Domain\ValueObject\AnimalId;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;
use PHPUnit\Framework\TestCase;

final class AnimalIdTest extends TestCase
{
    private const string VALID_UUID =
        '019b18a0-17e7-7ae0-8c2e-25caf5a88bb3';

    public function testCreatesAnimalIdFromValidUuidV7(): void
    {
        $animalId = AnimalId::fromString(self::VALID_UUID);

        self::assertSame(self::VALID_UUID, $animalId->value());
        self::assertSame($animalId->value(), (string) $animalId);
    }

    public function testRejectsInvalidUuid(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        AnimalId::fromString('invalid-uuid');
    }

    public function testRejectsUuidV4(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        AnimalId::fromString(
            '550e8400-e29b-41d4-a716-446655440000'
        );
    }

    public function testComparesTwoIdentifiers(): void
    {
        $first = AnimalId::fromString(self::VALID_UUID);
        $second = AnimalId::fromString(self::VALID_UUID);

        self::assertTrue($first->equals($second));
    }

    public function testDifferentIdentifierTypesAreNotEqual(): void
    {
        $animalId = AnimalId::fromString(self::VALID_UUID);
        $workspaceId = WorkspaceId::fromString(self::VALID_UUID);

        self::assertFalse($animalId->equals($workspaceId));
    }

    public function testNormalizesUuidToLowercase(): void
    {
        $uppercaseUuid = strtoupper(self::VALID_UUID);

        $animalId = AnimalId::fromString($uppercaseUuid);

        self::assertSame(self::VALID_UUID, $animalId->value());
    }
}
