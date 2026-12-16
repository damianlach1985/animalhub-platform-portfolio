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
use Symfony\Component\HttpClient\Exception\TimeoutException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;

final class AnimalFlowTest extends WebTestCase
{
    private const string PASSWORD = 'animal-flow-password';
    private const string SPECIES_ID = '019b2000-0000-7000-8000-000000000001';
    private const string HISTORICAL_SPECIES_ID = '019b18a0-17e7-7ae0-8c2e-25caf5a88bb5';

    /** @var list<string> */
    private array $userIds = [];

    /** @var list<string> */
    private array $workspaceIds = [];

    public function testPreviewRejectsUnauthenticatedAndUnauthorizedRequestsWithoutCallingFastApi(): void
    {
        $client = static::createClient();
        $owner = $this->createUser();
        $viewer = $this->createUser();
        $csrf = $this->login($client, $owner);
        $workspaceId = $this->createWorkspace($client, $csrf);
        $foreignId = $this->createWorkspace($client, $csrf);
        $path = $this->animalsPath($workspaceId).'/preview';
        $this->grantMembership($workspaceId, $viewer, MembershipRole::VIEWER);
        $client->disableReboot();

        $http = $this->mockPreview(static function (): never {
            self::fail('FastAPI must not receive rejected requests.');
        });
        $client->jsonRequest('POST', $path, ['text' => 'Azazel']);
        self::assertResponseStatusCodeSame(403);

        $client->jsonRequest('POST', $path, ['text' => str_repeat('ą', 2001)], ['HTTP_X_CSRF_TOKEN' => $csrf]);
        self::assertResponseStatusCodeSame(400);

        $client->restart();
        $client->jsonRequest('POST', $path, ['text' => 'Azazel']);
        self::assertResponseStatusCodeSame(401);

        $csrf = $this->login($client, $viewer);
        $client->jsonRequest('POST', $path, ['text' => 'Azazel'], ['HTTP_X_CSRF_TOKEN' => $csrf]);
        self::assertResponseStatusCodeSame(403);
        $client->jsonRequest('POST', $this->animalsPath($foreignId).'/preview', ['text' => 'Azazel'], ['HTTP_X_CSRF_TOKEN' => $csrf]);
        self::assertResponseStatusCodeSame(404);
        self::assertSame(0, $http->getRequestsCount());
    }

    public function testPreviewReturnsOnlyValidatedDraftWithoutSavingAnimal(): void
    {
        $client = static::createClient();
        $csrf = $this->login($client, $this->createUser());
        $workspaceId = $this->createWorkspace($client, $csrf);
        $client->disableReboot();
        $this->mockPreview(static function (string $method, string $url, array $options): MockResponse {
            self::assertSame('POST', $method);
            self::assertStringEndsWith('/api/v1/animals/preview', $url);
            self::assertSame(['text' => 'Azazel waży 450 g'], json_decode($options['body'], true, flags: JSON_THROW_ON_ERROR));
            self::assertSame(10.0, $options['max_duration']);

            return new MockResponse('{"name":"Azazel","species_query":"pyton królewski","weight_grams":450,"internal":"discard"}');
        });

        $client->jsonRequest('POST', $this->animalsPath($workspaceId).'/preview',
            ['text' => 'Azazel waży 450 g'], ['HTTP_X_CSRF_TOKEN' => $csrf]);
        self::assertResponseIsSuccessful();
        self::assertSame(['name' => 'Azazel', 'species_query' => 'pyton królewski', 'weight_grams' => 450], $this->responseData($client));
        $client->request('GET', $this->animalsPath($workspaceId));
        self::assertSame(['items' => [], 'nextPage' => null], $this->responseData($client));
    }

    public function testPreviewLimitsEachUserAndWorkspaceBeforeCallingFastApi(): void
    {
        $client = static::createClient();
        $owner = $this->createUser();
        $editor = $this->createUser();
        $csrf = $this->login($client, $owner);
        $workspaceId = $this->createWorkspace($client, $csrf);
        $otherId = $this->createWorkspace($client, $csrf);
        $this->grantMembership($workspaceId, $editor, MembershipRole::EDITOR);
        $client->disableReboot();
        $calls = 0;
        $this->mockPreview(static function () use (&$calls): MockResponse {
            ++$calls;

            return new MockResponse('{"name":null,"species_query":null,"weight_grams":null}');
        });

        $path = $this->animalsPath($workspaceId).'/preview';
        $payload = ['text' => 'Azazel'];
        $headers = ['HTTP_X_CSRF_TOKEN' => $csrf];
        $client->jsonRequest('POST', $path, $payload, $headers);
        self::assertResponseIsSuccessful();
        $client->jsonRequest('POST', $path, $payload, $headers);
        self::assertResponseIsSuccessful();
        $client->jsonRequest('POST', $this->animalsPath($otherId).'/preview', $payload, $headers);
        self::assertResponseStatusCodeSame(429);
        self::assertGreaterThan(0, (int) $client->getResponse()->headers->get('Retry-After'));
        self::assertSame(2, $calls);

        $client->restart();
        $headers = ['HTTP_X_CSRF_TOKEN' => $this->login($client, $editor)];
        $client->jsonRequest('POST', $path, $payload, $headers);
        self::assertResponseIsSuccessful();
        $client->jsonRequest('POST', $path, $payload, $headers);
        self::assertResponseStatusCodeSame(429);
        self::assertGreaterThan(0, (int) $client->getResponse()->headers->get('Retry-After'));
        self::assertSame(3, $calls);
    }

    public function testPreviewReturnsGenericErrorOnTimeoutOrInvalidUpstreamResponse(): void
    {
        $client = static::createClient();
        $csrf = $this->login($client, $this->createUser());
        $workspaceId = $this->createWorkspace($client, $csrf);
        $client->disableReboot();
        $calls = 0;
        $this->mockPreview(static function () use (&$calls): MockResponse {
            if (1 === ++$calls) {
                throw new TimeoutException('private upstream details');
            }

            return new MockResponse('{"name":null,"species_query":42,"weight_grams":450}');
        });
        $path = $this->animalsPath($workspaceId).'/preview';
        $payload = ['text' => 'Azazel'];
        $headers = ['HTTP_X_CSRF_TOKEN' => $csrf];

        $client->jsonRequest('POST', $path, $payload, $headers);
        self::assertResponseStatusCodeSame(504);
        self::assertSame(['error' => 'AI preview timed out.'], $this->responseData($client));

        $client->jsonRequest('POST', $path, $payload, $headers);
        self::assertResponseStatusCodeSame(502);
        self::assertSame(['error' => 'AI preview is temporarily unavailable.'], $this->responseData($client));
    }

    private function mockPreview(callable $response): MockHttpClient
    {
        $http = new MockHttpClient($response, 'http://ai-service:8000');
        self::getContainer()->set('test.animal_preview.client', $http);

        return $http;
    }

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

    public function testRegistersAndReadsAnimalsWithoutSpecies(): void
    {
        $client = static::createClient();
        $csrf = $this->login($client, $this->createUser());
        $workspaceId = $this->createWorkspace($client, $csrf);

        foreach ([['name' => 'Pominięty gatunek'], ['name' => 'Jawny null', 'speciesId' => null]] as $payload) {
            $client->jsonRequest('POST', $this->animalsPath($workspaceId), $payload, ['HTTP_X_CSRF_TOKEN' => $csrf]);
            self::assertResponseStatusCodeSame(201);
            $client->request('GET', $client->getResponse()->headers->get('Location'));
            self::assertResponseIsSuccessful();
            self::assertArrayHasKey('speciesId', $this->responseData($client));
            self::assertNull($this->responseData($client)['speciesId']);
        }

        $client->request('GET', $this->animalsPath($workspaceId));
        self::assertResponseIsSuccessful();
        self::assertSame([null, null], array_column($this->responseData($client)['items'], 'speciesId'));
    }

    public function testCatalogListsSelectableSpeciesAndRegistrationRejectsOtherIds(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/species');
        self::assertResponseIsSuccessful();
        $catalog = array_column($this->responseData($client), null, 'id');
        self::assertSame([
            'id' => self::SPECIES_ID,
            'polishName' => 'Pyton królewski',
            'scientificName' => 'Python regius',
        ], $catalog[self::SPECIES_ID]);
        self::assertArrayNotHasKey(self::HISTORICAL_SPECIES_ID, $catalog);

        $csrf = $this->login($client, $this->createUser());
        $workspaceId = $this->createWorkspace($client, $csrf);
        foreach ([(string) Uuid::v7(), (string) Uuid::v4(), self::HISTORICAL_SPECIES_ID] as $speciesId) {
            $client->jsonRequest('POST', $this->animalsPath($workspaceId), ['speciesId' => $speciesId], ['HTTP_X_CSRF_TOKEN' => $csrf]);
            self::assertResponseStatusCodeSame(422);
        }

        $client->request('GET', $this->animalsPath($workspaceId));
        self::assertSame(['items' => [], 'nextPage' => null], $this->responseData($client));
    }

    public function testCanReadAnimalWithHistoricalSpecies(): void
    {
        $client = static::createClient();
        $csrf = $this->login($client, $this->createUser());
        $workspaceId = $this->createWorkspace($client, $csrf);
        $animalId = (string) Uuid::v7();

        $connection = self::getContainer()->get(EntityManagerInterface::class)->getConnection();
        $connection->insert('animals', [
            'id' => $animalId,
            'identity_id' => (string) Uuid::v7(),
            'workspace_id' => $workspaceId,
            'species_id' => self::HISTORICAL_SPECIES_ID,
            'name' => 'Starsze zwierzę',
            'status' => 'active',
        ]);

        $client->request('GET', $this->animalsPath($workspaceId).'/'.$animalId);
        self::assertResponseIsSuccessful();
        self::assertSame(self::HISTORICAL_SPECIES_ID, $this->responseData($client)['speciesId']);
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
                    $connection->delete('animal_preview_quota', ['scope' => 'workspace', 'subject_id' => $workspaceId]);
                    $connection->delete('animals', ['workspace_id' => $workspaceId]);
                    $connection->delete('memberships', ['workspace_id' => $workspaceId]);
                    $connection->delete('workspaces', ['id' => $workspaceId]);
                }
                foreach ($this->userIds as $userId) {
                    $connection->delete('animal_preview_quota', ['scope' => 'user', 'subject_id' => $userId]);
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
