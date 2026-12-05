<?php

declare(strict_types=1);

namespace App\Platform\Identity\Infrastructure\Security;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final readonly class ApiCsrfProtection
{
    public function __construct(private CsrfTokenManagerInterface $tokens)
    {
    }

    public function permitsWrite(Request $request): bool
    {
        $token = $request->headers->get(SessionAuthenticator::CSRF_HEADER);

        return null !== $token && $this->tokens->isTokenValid(new CsrfToken(SessionAuthenticator::WRITE_CSRF_ID, $token));
    }
}
