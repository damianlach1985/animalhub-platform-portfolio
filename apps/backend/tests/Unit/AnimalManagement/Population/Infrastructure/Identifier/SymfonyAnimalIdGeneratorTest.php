<?php

declare(strict_types=1);

namespace App\Tests\Unit\AnimalManagement\Population\Infrastructure\Identifier;

use App\AnimalManagement\Population\Domain\ValueObject\AnimalId;
use App\AnimalManagement\Population\Infrastructure\Identifier\SymfonyAnimalIdGenerator;
use PHPUnit\Framework\TestCase;

final class SymfonyAnimalIdGeneratorTest extends TestCase
{
    public function testGeneratesValidAnimalId(): void
    {
        $generator = new SymfonyAnimalIdGenerator();

        $id = $generator->generate();

        self::assertInstanceOf(AnimalId::class, $id);
        self::assertSame('7', $id->value()[14]);
    }

    public function testGeneratesUniqueIdentifiers(): void
    {
        $generator = new SymfonyAnimalIdGenerator();

        $first = $generator->generate();
        $second = $generator->generate();

        self::assertFalse($first->equals($second));
    }
}
