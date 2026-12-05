<?php

declare(strict_types=1);

namespace App\Controller;

use App\AnimalManagement\Population\Application\Command\RegisterAnimal\RegisterAnimalCommand;
use App\AnimalManagement\Population\Application\Port\AnimalIdGenerator;
use App\AnimalManagement\Population\Domain\ValueObject\AnimalId;
use App\AnimalManagement\Population\Domain\ValueObject\AnimalIdentityId;
use App\AnimalManagement\Population\Domain\ValueObject\SpeciesId;
use App\AnimalManagement\Population\Infrastructure\Persistence\Doctrine\Repository\DoctrineAnimalRepository;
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
    ): JsonResponse {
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

        try {
            $data = $request->toArray();
            $species = SpeciesId::fromString(is_string($data['speciesId'] ?? null) ? $data['speciesId'] : '');
        } catch (JsonException | \InvalidArgumentException) {
            return new JsonResponse(['error' => 'Provide a valid speciesId in a JSON object.'], 400);
        }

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

    #[Route('/{animalId}', name: 'api_get_animal', methods: ['GET'])]
    public function get(
        string $workspaceId,
        string $animalId,
        #[CurrentUser] User $user,
        DoctrineAnimalRepository $animals,
    ): JsonResponse {
        try {
            $workspace = WorkspaceId::fromString($workspaceId);
        } catch (\InvalidArgumentException) {
            return new JsonResponse(['error' => 'Workspace not found.'], 404);
        }

        if (null === $this->memberships->roleFor($workspace, $user->id())) {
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
            'speciesId' => $animal->speciesId()->value(),
            'status' => $animal->status()->value,
            'name' => $animal->name(),
        ]);
    }
}
