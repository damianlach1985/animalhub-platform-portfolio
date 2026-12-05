<?php

declare(strict_types=1);

namespace App\Platform\Identity\Infrastructure\Security;

use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

final class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    public function __construct(
        private readonly string $id,
        private readonly string $email,
        private string $password = '',
    ) {
    }

    public function id(): string
    {
        return $this->id;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getRoles(): array
    {
        return ['ROLE_USER'];
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function __serialize(): array
    {
        $data = (array) $this;
        // Symfony compares this fingerprint when it refreshes the session user.
        $data["\0".self::class."\0password"] = hash('crc32c', $this->password);

        return $data;
    }

    public function changePasswordHash(string $passwordHash): void
    {
        $this->password = $passwordHash;
    }
}
