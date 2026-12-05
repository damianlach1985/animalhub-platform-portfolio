<?php

declare(strict_types=1);

namespace App\Platform\Identity\Infrastructure\Security;

use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\CsrfTokenBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

final class SessionAuthenticator extends AbstractAuthenticator implements AuthenticationEntryPointInterface
{
    public const string LOGIN_CSRF_ID = 'login';
    public const string WRITE_CSRF_ID = 'api_write';
    public const string CSRF_HEADER = 'X-CSRF-Token';

    public function supports(Request $request): bool
    {
        return $request->isMethod('POST') && 'api_login' === $request->attributes->get('_route');
    }

    public function authenticate(Request $request): Passport
    {
        try {
            $data = $request->toArray();
        } catch (JsonException) {
            throw new BadCredentialsException();
        }

        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null;
        if (!is_string($email) || '' === trim($email) || strlen($email) > 254
            || !is_string($password) || '' === $password || strlen($password) > 72) {
            throw new BadCredentialsException();
        }

        return new Passport(
            new UserBadge(strtolower(trim($email))),
            new PasswordCredentials($password),
            [new CsrfTokenBadge(self::LOGIN_CSRF_ID, $request->headers->get(self::CSRF_HEADER))],
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): JsonResponse
    {
        return new JsonResponse(null, 204);
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): JsonResponse
    {
        return new JsonResponse(['error' => 'Login failed.'], 401);
    }

    public function start(Request $request, ?AuthenticationException $authException = null): JsonResponse
    {
        return new JsonResponse(['error' => 'Authentication required.'], 401);
    }
}
