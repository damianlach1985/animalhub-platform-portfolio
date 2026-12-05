<?php

declare(strict_types=1);

namespace App\Controller;

use App\Platform\Identity\Infrastructure\Security\SessionAuthenticator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class SessionController
{
    #[Route('/api/v1/csrf/login', name: 'api_login_csrf', methods: ['GET'])]
    public function loginToken(CsrfTokenManagerInterface $tokens): JsonResponse
    {
        return $this->token($tokens, SessionAuthenticator::LOGIN_CSRF_ID);
    }

    #[Route('/api/v1/login', name: 'api_login', methods: ['POST'])]
    public function login(): never
    {
        throw new \LogicException('The security firewall handles this route.');
    }

    #[Route('/api/v1/csrf/write', name: 'api_write_csrf', methods: ['GET'])]
    public function writeToken(CsrfTokenManagerInterface $tokens): JsonResponse
    {
        return $this->token($tokens, SessionAuthenticator::WRITE_CSRF_ID);
    }

    private function token(CsrfTokenManagerInterface $tokens, string $id): JsonResponse
    {
        return new JsonResponse(
            ['csrfToken' => $tokens->getToken($id)->getValue()],
            headers: ['Cache-Control' => 'no-store'],
        );
    }
}
