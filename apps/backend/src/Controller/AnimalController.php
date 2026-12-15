<?php

declare(strict_types=1);

namespace App\Controller;

use App\AnimalManagement\Population\Application\Command\RegisterAnimal\RegisterAnimalCommand;
use App\AnimalManagement\Population\Application\Port\AnimalIdGenerator;
use App\AnimalManagement\Population\Domain\ValueObject\AnimalId;
use App\AnimalManagement\Population\Domain\ValueObject\AnimalIdentityId;
use App\AnimalManagement\Population\Domain\ValueObject\SpeciesId;
use App\AnimalManagement\Population\Infrastructure\Persistence\Doctrine\Repository\DoctrineAnimalRepository;
use App\AnimalManagement\Population\Infrastructure\Preview\FastApiPreviewClient;
use App\AnimalManagement\Population\Infrastructure\Preview\PreviewQuota;
use App\AnimalManagement\Population\Infrastructure\Preview\PreviewRateExceeded;
use App\AnimalManagement\SpeciesCatalog\SpeciesCatalog;
use App\Platform\Identity\Infrastructure\Security\ApiCsrfProtection;
use App\Platform\Identity\Infrastructure\Security\User;
use App\Platform\Workspace\Domain\Repository\MembershipRepository;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Uid\UuidV7;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpClientException;
use Symfony\Contracts\HttpClient\Exception\TimeoutExceptionInterface;

#[Route('/api/v1/workspaces/{workspaceId}/animals')]
final readonly class AnimalController
{
    public function __construct(private MembershipRepository $memberships)
    {
    }

    #[Route('', name: 'api_register_animal', methods: ['POST'])]
    public function register(
        string $workspaceId,
        Request $request,
        #[CurrentUser] User $user,
        AnimalIdGenerator $animalIds,
        MessageBusInterface $bus,
        UrlGeneratorInterface $urls,
        ApiCsrfProtection $csrf,
        SpeciesCatalog $catalog,
    ): JsonResponse {
        $workspace = $this->workspaceForWrite($workspaceId, $user, $request, $csrf);
        if ($workspace instanceof JsonResponse) {
            return $workspace;
        }

        try {
            $data = $request->toArray();
            $speciesValue = $data['speciesId'] ?? null;
            $speciesUuid = null === $speciesValue ? null : Uuid::fromString(is_string($speciesValue) ? $speciesValue : '');
        } catch (JsonException | \InvalidArgumentException) {
            return new JsonResponse(['error' => 'Provide a valid speciesId or null in a JSON object.'], 400);
        }

        if (null !== $speciesUuid && (!$speciesUuid instanceof UuidV7 || !$catalog->isSelectable($speciesUuid->toRfc4122()))) {
            return new JsonResponse(['error' => 'Species is not available for registration.'], 422);
        }

        $species = null === $speciesUuid ? null : SpeciesId::fromString($speciesUuid->toRfc4122());
        $name = $data['name'] ?? null;
        if (null !== $name && (!is_string($name) || '' === trim($name)
            || mb_strlen(trim($name)) > 255 || str_contains($name, "\0"))) {
            return new JsonResponse(['error' => 'Animal name must contain 1 to 255 characters or be null.'], 400);
        }

        $animalId = $animalIds->generate();
        $identityId = AnimalIdentityId::fromString(Uuid::v7()->toRfc4122());
        $bus->dispatch(new RegisterAnimalCommand($animalId, $identityId, $workspace, $species, $name));

        return new JsonResponse(
            ['id' => $animalId->value(), 'identityId' => $identityId->value()],
            201,
            ['Location' => $urls->generate('api_get_animal', [
                'workspaceId' => $workspace->value(),
                'animalId' => $animalId->value(),
            ])],
        );
    }

    #[Route('/preview', name: 'api_preview_animal', methods: ['POST'])]
    public function preview(
        string $workspaceId,
        Request $request,
        #[CurrentUser] User $user,
        ApiCsrfProtection $csrf,
        PreviewQuota $quota,
        FastApiPreviewClient $client,
    ): JsonResponse {
        $workspace = $this->workspaceForWrite($workspaceId, $user, $request, $csrf);
        if ($workspace instanceof JsonResponse) {
            return $workspace;
        }

        try {
            $text = $request->toArray()['text'] ?? null;
        } catch (JsonException) {
            $text = null;
        }

        if (!is_string($text) || '' === trim($text) || mb_strlen($text) > 2000) {
            return new JsonResponse(['error' => 'Provide a description of 1 to 2000 characters.'], 400);
        }

        try {
            $quota->consume($user->id(), $workspace->value());
        } catch (PreviewRateExceeded $error) {
            return new JsonResponse(
                ['error' => 'Preview limit reached. Try again later.'],
                429,
                ['Retry-After' => (string) $error->retryAfter],
            );
        }

        try {
            return new JsonResponse($client->preview($text));
        } catch (TimeoutExceptionInterface) {
            return new JsonResponse(['error' => 'AI preview timed out.'], 504);
        } catch (HttpClientException | \UnexpectedValueException) {
            return new JsonResponse(['error' => 'AI preview is temporarily unavailable.'], 502);
        }
    }

    #[Route('', name: 'api_list_animals', methods: ['GET'])]
    public function list(
        string $workspaceId,
        Request $request,
        #[CurrentUser] User $user,
        DoctrineAnimalRepository $animals,
    ): JsonResponse {
        $workspace = $this->readableWorkspace($workspaceId, $user);
        if (null === $workspace) {
            return new JsonResponse(['error' => 'Workspace not found.'], 404);
        }

        $pageSize = 20;
        $page = $request->query->filter('page', 1, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => intdiv(PHP_INT_MAX, $pageSize) - 1],
            'flags' => FILTER_NULL_ON_FAILURE,
        ]);
        if (null === $page) {
            return new JsonResponse(['error' => 'Invalid page.'], 400);
        }

        $items = $animals->listInWorkspace($workspace, $pageSize + 1, ($page - 1) * $pageSize);

        return new JsonResponse([
            'items' => array_slice($items, 0, $pageSize),
            'nextPage' => count($items) > $pageSize ? $page + 1 : null,
        ], headers: ['Cache-Control' => 'private, no-store']);
    }

    #[Route('/{animalId}', name: 'api_get_animal', methods: ['GET'])]
    public function get(
        string $workspaceId,
        string $animalId,
        #[CurrentUser] User $user,
        DoctrineAnimalRepository $animals,
    ): JsonResponse {
        $workspace = $this->readableWorkspace($workspaceId, $user);
        if (null === $workspace) {
            return new JsonResponse(['error' => 'Workspace not found.'], 404);
        }

        try {
            $id = AnimalId::fromString($animalId);
        } catch (\InvalidArgumentException) {
            return new JsonResponse(['error' => 'Animal not found.'], 404);
        }

        $animal = $animals->findInWorkspace($workspace, $id);
        if (null === $animal) {
            return new JsonResponse(['error' => 'Animal not found.'], 404);
        }

        return new JsonResponse([
            'id' => $animal->id()->value(),
            'identityId' => $animal->identityId()->value(),
            'workspaceId' => $animal->workspaceId()->value(),
            'speciesId' => $animal->speciesId()?->value(),
            'status' => $animal->status()->value,
            'name' => $animal->name(),
        ]);
    }

    private function workspaceForWrite(
        string $workspaceId,
        User $user,
        Request $request,
        ApiCsrfProtection $csrf,
    ): WorkspaceId | JsonResponse {
        try {
            $workspace = WorkspaceId::fromString($workspaceId);
        } catch (\InvalidArgumentException) {
            return new JsonResponse(['error' => 'Workspace not found.'], 404);
        }

        $role = $this->memberships->roleFor($workspace, $user->id());
        if (null === $role) {
            return new JsonResponse(['error' => 'Workspace not found.'], 404);
        }

        if (!$role->canRegisterAnimals()) {
            return new JsonResponse(['error' => 'Access denied.'], 403);
        }

        if (!$csrf->permitsWrite($request)) {
            return new JsonResponse(['error' => 'Invalid CSRF token.'], 403);
        }

        return $workspace;
    }

    private function readableWorkspace(string $workspaceId, User $user): ?WorkspaceId
    {
        try {
            $workspace = WorkspaceId::fromString($workspaceId);
        } catch (\InvalidArgumentException) {
            return null;
        }

        return null === $this->memberships->roleFor($workspace, $user->id()) ? null : $workspace;
    }
}
