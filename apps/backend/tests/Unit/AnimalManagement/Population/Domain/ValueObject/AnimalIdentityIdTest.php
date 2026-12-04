<?php

declare(strict_types=1);

namespace App\Tests\Unit\AnimalManagement\Population\Domain\ValueObject;

use App\AnimalManagement\Population\Domain\ValueObject\AnimalIdentityId;
use PHPUnit\Framework\TestCase;

final class AnimalIdentityIdTest extends TestCase
{
    public function testCreatesAnimalIdentityId(): void
    {
        $uuid = '019b18a0-17e7-7ae0-8c2e-25caf5a88bb3';

        $identityId = AnimalIdentityId::fromString($uuid);

        self::assertSame($uuid, $identityId->value());
    }

    public function testTwoIdsWithSameValueAreEqual(): void
    {
        $uuid = '019b18a0-17e7-7ae0-8c2e-25caf5a88bb3';

        $first = AnimalIdentityId::fromString($uuid);
        $second = AnimalIdentityId::fromString($uuid);

        self::assertTrue($first->equals($second));
    }
}
