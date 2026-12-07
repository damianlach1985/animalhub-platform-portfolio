<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Platform\Identity\Infrastructure\Security\User;
use App\Platform\Workspace\Domain\Entity\Membership;
use App\Platform\Workspace\Domain\Entity\Workspace;
use App\Platform\Workspace\Domain\ValueObject\MembershipRole;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;

final class AnimalFlowTest extends WebTestCase
{
    private const string PASSWORD = 'animal-flow-password';
    private const string SPECIES_ID = '019b18a0-17e7-7ae0-8c2e-25caf5a88bb5';

    /** @var list<string> */
    private array $userIds = [];

    /** @var list<string> */
    private array $workspaceIds = [];

    public function testWorkspaceListUsesOnlyCurrentUsersMemberships(): void
    {
        $client = static::createClient();
        $owner = $this->createUser();
        $viewer = $this->createUser();

        $client->request('GET', '/api/v1/workspaces');
        self::assertResponseStatusCodeSame(401);

        $csrf = $this->login($client, $owner);
        $visibleId = $this->createWorkspace($client, $csrf);
        $this->createWorkspace($client, $csrf);

        $client->restart();
        $this->login($client, $viewer);
        $client->request('GET', '/api/v1/workspaces');
        self::assertResponseIsSuccessful();
        self::assertSame([], $this->responseData($client));

        $this->grantMembership($visibleId, $viewer, MembershipRole::VIEWER);
        $client->request('GET', '/api/v1/workspaces');
        self::assertResponseIsSuccessful();
        self::assertSame([[
            'id' => $visibleId,
            'name' => 'Animal test workspace',
            'type' => 'personal',
            'role' => 'VIEWER',
        ]], $this->responseData($client));
    }

    public function testOwnerLogsInCreatesWorkspaceRegistersAndReadsAnimal(): void
    {
        $client = static::createClient();
        $owner = $this->createUser();

        $client->jsonRequest('POST', '/api/v1/workspaces', ['name' => 'Animals', 'type' => 'personal']);
        self::assertResponseStatusCodeSame(401);

        $client->jsonRequest('POST', '/api/v1/login', [
            'email' => $owner->getUserIdentifier(),
            'password' => self::PASSWORD,
        ]);
        self::assertResponseStatusCodeSame(401);

        $client->request('GET', '/api/v1/csrf/login');
        self::assertResponseIsSuccessful();
        $client->jsonRequest('POST', '/api/v1/login', [
            'email' => $owner->getUserIdentifier(),
            'password' => 'incorrect-password',
        ], ['HTTP_X_CSRF_TOKEN' => $this->responseData($client)['csrfToken']]);
        self::assertResponseStatusCodeSame(401);
        $client->request('GET', '/api/v1/csrf/write');
        self::assertResponseStatusCodeSame(401);

        $csrf = $this->login($client, $owner);
        $client->jsonRequest('POST', '/api/v1/workspaces', ['name' => 'Animals', 'type' => 'personal']);
        self::assertResponseStatusCodeSame(403);
        $workspaceId = $this->createWorkspace($client, $csrf);

        $client->jsonRequest('POST', $this->animalsPath($workspaceId), ['speciesId' => self::SPECIES_ID]);
        self::assertResponseStatusCodeSame(403);

        self::assertSame(['error' => 'Invalid CSRF token.'], $this->responseData($client));
        self::assertSame(0, (int) self::getContainer()->get(EntityManagerInterface::class)
            ->getConnection()->fetchOne('SELECT COUNT(*) FROM animals WHERE workspace_id = ?', [$workspaceId]));

        $this->register($client, $workspaceId, $csrf);
        $created = $this->responseData($client);
        $location = $client->getResponse()->headers->get('Location');

        self::assertSame($this->animalsPath($workspaceId).'/'.$created['id'], $location);
        self::assertInstanceOf(Uuid::class, Uuid::fromString($created['identityId']));

        $client->request('GET', $location);
        self::assertResponseIsSuccessful();
        self::assertSame([
            'id' => $created['id'],
            'identityId' => $created['identityId'],
            'workspaceId' => $workspaceId,
            'speciesId' => self::SPECIES_ID,
            'status' => 'active',
            'name' => 'Azazel',
        ], $this->responseData($client));
    }

    public function testViewerCanReadButCannotRegisterAndOutsiderCannotAccess(): void
    {
        $client = static::createClient();
        $owner = $this->createUser();
        $viewer = $this->createUser();
        $outsider = $this->createUser();

        $csrf = $this->login($client, $owner);
        $workspaceId = $this->createWorkspace($client, $csrf);
        $this->register($client, $workspaceId, $csrf);
        $animalId = $this->responseData($client)['id'];
        $location = $this->animalsPath($workspaceId).'/'.$animalId;
        $this->grantMembership($workspaceId, $viewer, MembershipRole::VIEWER);

        $client->restart();
        $csrf = $this->login($client, $viewer);
        $client->request('GET', $location);
        self::assertResponseIsSuccessful();
        $client->jsonRequest('POST', $this->animalsPath($workspaceId), ['speciesId' => self::SPECIES_ID], ['HTTP_X_CSRF_TOKEN' => $csrf]);
        self::assertResponseStatusCodeSame(403);
        self::assertSame(['error' => 'Access denied.'], $this->responseData($client));

        $client->restart();
        $csrf = $this->login($client, $outsider);
        $otherWorkspaceId = $this->createWorkspace($client, $csrf);
        $client->request('GET', $location);
        self::assertResponseStatusCodeSame(404);
        $client->jsonRequest('POST', $this->animalsPath($workspaceId), ['speciesId' => self::SPECIES_ID], ['HTTP_X_CSRF_TOKEN' => $csrf]);
        self::assertResponseStatusCodeSame(404);

        $client->request('GET', $this->animalsPath($otherWorkspaceId).'/'.$animalId);
        self::assertResponseStatusCodeSame(404);

        $client->restart();
        $client->request('GET', $location);
        self::assertResponseStatusCodeSame(401);
        $client->jsonRequest('POST', $this->animalsPath($workspaceId), ['speciesId' => self::SPECIES_ID]);
        self::assertResponseStatusCodeSame(401);
    }

    public function testViewerListsOnlyAnimalsFromTheRequestedWorkspace(): void
    {
        $client = static::createClient();
        $owner = $this->createUser();
        $viewer = $this->createUser();
        $csrf = $this->login($client, $owner);

        $workspaceId = $this->createWorkspace($client, $csrf);
        $otherId = $this->createWorkspace($client, $csrf);
        $inaccessibleId = $this->createWorkspace($client, $csrf);
        $expected = [];
        for ($i = 0; $i < 21; ++$i) {
            $this->register($client, $workspaceId, $csrf);
            $expected[] = [
                'id' => $this->responseData($client)['id'],
                'name' => 'Azazel',
                'speciesId' => self::SPECIES_ID,
                'status' => 'active',
            ];
        }
        usort($expected, static fn (array $a, array $b): int => strcmp($b['id'], $a['id']));
        $this->register($client, $otherId, $csrf);
        $otherAnimalId = $this->responseData($client)['id'];

        $this->grantMembership($workspaceId, $viewer, MembershipRole::VIEWER);
        $this->grantMembership($otherId, $viewer, MembershipRole::VIEWER);
        $client->restart();
        $client->request('GET', $this->animalsPath($workspaceId));
        self::assertResponseStatusCodeSame(401);

        $this->login($client, $viewer);
        $client->request('GET', $this->animalsPath($inaccessibleId));
        self::assertResponseStatusCodeSame(404);

        $client->request('GET', $this->animalsPath($workspaceId));
        self::assertResponseIsSuccessful();
        self::assertSame(['items' => array_slice($expected, 0, 20), 'nextPage' => 2], $this->responseData($client));

        $client->request('GET', $this->animalsPath($workspaceId).'?page=2');
        self::assertResponseIsSuccessful();
        self::assertSame(['items' => array_slice($expected, 20), 'nextPage' => null], $this->responseData($client));

        $client->request('GET', $this->animalsPath($otherId));
        self::assertResponseIsSuccessful();
        self::assertSame([$otherAnimalId], array_column($this->responseData($client)['items'], 'id'));

        $client->request('GET', $this->animalsPath($workspaceId).'?page=0');
        self::assertResponseStatusCodeSame(400);
    }

    public function testRoleChangesTakeEffectInTheSameSession(): void
    {
        $client = static::createClient();
        $owner = $this->createUser();
        $editor = $this->createUser();
        $workspaceId = $this->createWorkspace($client, $this->login($client, $owner));
        $this->grantMembership($workspaceId, $editor, MembershipRole::EDITOR);

        $client->restart();
        $csrf = $this->login($client, $editor);
        $this->register($client, $workspaceId, $csrf);
        $location = $client->getResponse()->headers->get('Location');
        $client->request('GET', $location);
        self::assertResponseIsSuccessful();

        $membership = ['workspace_id' => $workspaceId, 'user_id' => $editor->id()];
        $connection = self::getContainer()->get(EntityManagerInterface::class)->getConnection();
        self::assertSame(1, (int) $connection->update('memberships', ['role' => MembershipRole::VIEWER->value], $membership));

        $client->jsonRequest('POST', $this->animalsPath($workspaceId), ['speciesId' => self::SPECIES_ID], ['HTTP_X_CSRF_TOKEN' => $csrf]);
        self::assertResponseStatusCodeSame(403);
        $client->request('GET', $location);
        self::assertResponseIsSuccessful();

        $connection = self::getContainer()->get(EntityManagerInterface::class)->getConnection();
        self::assertSame(1, (int) $connection->delete('memberships', $membership));

        $client->request('GET', $location);
        self::assertResponseStatusCodeSame(404);
        $client->jsonRequest('POST', $this->animalsPath($workspaceId), ['speciesId' => self::SPECIES_ID], ['HTTP_X_CSRF_TOKEN' => $csrf]);
        self::assertResponseStatusCodeSame(404);
    }

    protected function tearDown(): void
    {
        try {
            if ([] !== $this->userIds) {
                $connection = self::getContainer()->get(EntityManagerInterface::class)->getConnection();
                foreach ($this->workspaceIds as $workspaceId) {
                    $connection->delete('animals', ['workspace_id' => $workspaceId]);
                    $connection->delete('memberships', ['workspace_id' => $workspaceId]);
                    $connection->delete('workspaces', ['id' => $workspaceId]);
                }
                foreach ($this->userIds as $userId) {
                    $connection->delete('users', ['id' => $userId]);
                }
            }
        } finally {
            parent::tearDown();
        }
    }

    private function createUser(): User
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertSame('animalhub_test', $entityManager->getConnection()->fetchOne('SELECT current_database()'));

        $id = Uuid::v7()->toRfc4122();
        $user = new User($id, $id.'@example.test');
        $hasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        $user->changePasswordHash($hasher->hashPassword($user, self::PASSWORD));
        $entityManager->persist($user);
        $entityManager->flush();
        $this->userIds[] = $id;

        return $user;
    }

    private function grantMembership(string $workspaceId, User $user, MembershipRole $role): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist(new Membership(
            $entityManager->find(Workspace::class, WorkspaceId::fromString($workspaceId)),
            $entityManager->find(User::class, $user->id()),
            $role,
        ));
        $entityManager->flush();
    }

    private function login(KernelBrowser $client, User $user): string
    {
        $client->request('GET', '/api/v1/csrf/login');
        self::assertResponseIsSuccessful();

        $client->jsonRequest('POST', '/api/v1/login', [
            'email' => $user->getUserIdentifier(),
            'password' => self::PASSWORD,
        ], ['HTTP_X_CSRF_TOKEN' => $this->responseData($client)['csrfToken']]);
        self::assertResponseStatusCodeSame(204);

        $client->request('GET', '/api/v1/csrf/write');
        self::assertResponseIsSuccessful();

        return $this->responseData($client)['csrfToken'];
    }

    private function createWorkspace(KernelBrowser $client, string $csrf): string
    {
        $client->jsonRequest('POST', '/api/v1/workspaces', [
            'name' => 'Animal test workspace',
            'type' => 'personal',
        ], ['HTTP_X_CSRF_TOKEN' => $csrf]);
        self::assertResponseStatusCodeSame(201);

        $id = $this->responseData($client)['id'];
        $this->workspaceIds[] = $id;

        return $id;
    }

    private function register(KernelBrowser $client, string $workspaceId, string $csrf): void
    {
        $client->jsonRequest('POST', $this->animalsPath($workspaceId), [
            'speciesId' => self::SPECIES_ID,
            'name' => 'Azazel',
        ], ['HTTP_X_CSRF_TOKEN' => $csrf]);
        self::assertResponseStatusCodeSame(201);
    }

    private function animalsPath(string $workspaceId): string
    {
        return '/api/v1/workspaces/'.$workspaceId.'/animals';
    }

    private function responseData(KernelBrowser $client): array
    {
        return json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }
}
