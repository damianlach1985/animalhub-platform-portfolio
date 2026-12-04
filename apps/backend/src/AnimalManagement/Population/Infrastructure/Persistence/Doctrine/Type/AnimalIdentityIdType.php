<?php

declare(strict_types=1);

namespace App\AnimalManagement\Population\Infrastructure\Persistence\Doctrine\Type;

use App\AnimalManagement\Population\Domain\ValueObject\AnimalIdentityId;
use App\Shared\Infrastructure\Persistence\Doctrine\Type\AbstractUuidIdentifierType;

final class AnimalIdentityIdType extends AbstractUuidIdentifierType
{
    protected function identifierClass(): string
    {
        return AnimalIdentityId::class;
    }
}
