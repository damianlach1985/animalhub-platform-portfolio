<?php

declare(strict_types=1);

namespace App\Shared\Domain\Identifier;

abstract readonly class UuidV7Identifier  implements \Stringable
{
    private const string PATTERN =
        '/\A[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/i';

    final protected function __construct(
        private string $value,
    ) {
    }

    final public static function fromString(string $value): static
    {
        if (1 !== preg_match(self::PATTERN, $value)) {
            throw new \InvalidArgumentException(
                'Identifier must be a valid UUIDv7.'
            );
        }

        return new static(strtolower($value));
    }

    final public function value(): string
    {
        return $this->value;
    }

    final public function equals(self $other): bool
    {
        return static::class === $other::class
            && $this->value === $other->value;
    }

    final public function __toString(): string
    {
        return $this->value;
    }
}
