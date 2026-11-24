<?php

declare(strict_types=1);

namespace App\AnimalManagement\Population\Infrastructure\Persistence\Doctrine\Type;

use App\AnimalManagement\Population\Domain\ValueObject\AnimalId;
use App\Shared\Infrastructure\Persistence\Doctrine\Type\AbstractUuidIdentifierType;

final class AnimalIdType extends AbstractUuidIdentifierType
{
    protected function identifierClass(): string
    {
        return AnimalId::class;
    }
}
