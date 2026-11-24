<?php

declare(strict_types=1);

namespace App\AnimalManagement\Population\Infrastructure\Identifier;

use App\AnimalManagement\Population\Application\Port\AnimalIdGenerator;
use App\AnimalManagement\Population\Domain\ValueObject\AnimalId;
use Symfony\Component\Uid\Uuid;

final readonly class SymfonyAnimalIdGenerator implements AnimalIdGenerator
{
    public function generate(): AnimalId
    {
        return AnimalId::fromString(
            Uuid::v7()->toRfc4122()
        );
    }
}
