<?php


declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Type;

use App\Shared\Domain\Identifier\UuidV7Identifier;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\GuidType;

abstract class AbstractUuidIdentifierType extends GuidType
{
    /**
     * @return class-string<UuidV7Identifier>
     */
    abstract protected function identifierClass(): string;

    public function convertToPHPValue(
        mixed            $value,
        AbstractPlatform $platform,
    ): ?UuidV7Identifier
    {
        if ($value === null) {
            return null;
        }

        $identifierClass = $this->identifierClass();

        if ($value instanceof $identifierClass) {
            return $value;
        }

        if (!is_string($value)) {
            throw new \InvalidArgumentException(
                sprintf('Expected UUID string, got %s.', get_debug_type($value))
            );
        }

        return $identifierClass::fromString($value);
    }

    public function convertToDatabaseValue(
        mixed            $value,
        AbstractPlatform $platform,
    ): ?string
    {
        if ($value === null) {
            return null;
        }

        $identifierClass = $this->identifierClass();

        if (!$value instanceof $identifierClass) {
            throw new \InvalidArgumentException(
                sprintf(
                    'Expected %s, got %s.',
                    $identifierClass,
                    get_debug_type($value)
                )
            );
        }

        return $value->value();
    }
}
