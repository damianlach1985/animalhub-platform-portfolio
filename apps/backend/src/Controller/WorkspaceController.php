<?php

declare(strict_types=1);

namespace App\Controller;

use App\Platform\Identity\Infrastructure\Security\ApiCsrfProtection;
use App\Platform\Identity\Infrastructure\Security\User;
use App\Platform\Workspace\Application\Command\CreateOwnedWorkspace\CreateOwnedWorkspaceCommand;
use App\Platform\Workspace\Application\Command\CreateWorkspace\CreateWorkspaceCommand;
use App\Platform\Workspace\Domain\Repository\MembershipRepository;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceType;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Uid\Uuid;

final class WorkspaceController
{
    #[Route('/api/v1/workspaces', name: 'api_list_workspaces', methods: ['GET'])]
    public function list(#[CurrentUser] User $user, MembershipRepository $memberships): JsonResponse
    {
        return new JsonResponse(
            $memberships->workspacesForUser($user->id()),
            headers: ['Cache-Control' => 'private, no-store'],
        );
    }

    #[Route('/api/v1/workspaces', name: 'api_create_workspace', methods: ['POST'])]
    public function create(
        Request $request,
        #[CurrentUser] User $user,
        MessageBusInterface $bus,
        ApiCsrfProtection $csrf,
    ): JsonResponse {
        if (!$csrf->permitsWrite($request)) {
            return new JsonResponse(['error' => 'Invalid CSRF token.'], 403);
        }

        try {
            $data = $request->toArray();
        } catch (JsonException) {
            return new JsonResponse(['error' => 'Expected a JSON object.'], 400);
        }

        $name = $data['name'] ?? null;
        $type = is_string($data['type'] ?? null) ? WorkspaceType::tryFrom($data['type']) : null;
        if (!is_string($name) || '' === trim($name) || str_contains($name, "\0") || null === $type) {
            return new JsonResponse(['error' => 'Provide a name and a valid workspace type.'], 400);
        }

        $workspaceId = WorkspaceId::fromString(Uuid::v7()->toRfc4122());
        $bus->dispatch(new CreateOwnedWorkspaceCommand(
            new CreateWorkspaceCommand($workspaceId, $type, $name),
            $user,
        ));

        return new JsonResponse(['id' => $workspaceId->value(), 'name' => trim($name), 'type' => $type->value], 201);
    }
}
