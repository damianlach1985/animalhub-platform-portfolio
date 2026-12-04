<?php

declare(strict_types=1);

namespace App\Tests\Integration\AnimalManagement\Population\Application\Command\RegisterAnimal;

use App\AnimalManagement\Population\Application\Command\RegisterAnimal\RegisterAnimalCommand;
use App\AnimalManagement\Population\Domain\Entity\Animal;
use App\AnimalManagement\Population\Domain\ValueObject\AnimalIdentityId;
use App\AnimalManagement\Population\Domain\ValueObject\SpeciesId;
use App\AnimalManagement\Population\Infrastructure\Identifier\SymfonyAnimalIdGenerator;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Events;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Uid\Uuid;

final class RegisterAnimalCommandBusRollbackTest extends KernelTestCase
{
    public function testRollsBackWhenFailureOccursAfterInsert(): void
    {
        self::bootKernel();

        $container = self::getContainer();

        $entityManager = $container->get(EntityManagerInterface::class);
        $connection = $entityManager->getConnection();
        $bus = $container->get(MessageBusInterface::class);

        self::assertSame(
            'animalhub_test',
            $connection->fetchOne('SELECT current_database()')
        );

        $identityId = AnimalIdentityId::fromString(Uuid::v7()->toRfc4122());
        $animalId = (new SymfonyAnimalIdGenerator())->generate();

        $command = new RegisterAnimalCommand(
            animalId: $animalId,
            identityId: $identityId,
            workspaceId: WorkspaceId::fromString(
                '019b18a0-17e7-7ae0-8c2e-25caf5a88bb4'
            ),
            speciesId: SpeciesId::fromString(
                '019b18a0-17e7-7ae0-8c2e-25caf5a88bb5'
            ),
            name: 'Rollback Test',
        );

        // Testowy listener wymusza błąd po wykonaniu INSERT.
        $listener = new class {
            public bool $triggered = false;

            public function postPersist(PostPersistEventArgs $args): void
            {
                if (!$args->getObject() instanceof Animal) {
                    return;
                }

                $this->triggered = true;

                throw new \RuntimeException(
                    'Forced failure after INSERT'
                );
            }
        };

        $events = $entityManager->getEventManager();

        $events->addEventListener(
            [Events::postPersist],
            $listener
        );

        $failure = null;

        try {
            $bus->dispatch($command);
        } catch (\Throwable $exception) {
            $failure = $exception;
        } finally {
            $events->removeEventListener(
                [Events::postPersist],
                $listener
            );
        }

        self::assertTrue($listener->triggered);
        self::assertNotNull($failure);
        self::assertFalse($connection->isTransactionActive());

        // Rekord powinien zostać wycofany z PostgreSQL.
        try {
            $count = $connection->fetchOne(
                'SELECT COUNT(*) FROM animals WHERE id = :id',
                ['id' => $animalId->value()]
            );

            self::assertSame(0, (int) $count);
        } finally {
            // Awaryjne sprzątanie, gdyby test wykrył regresję.
            $connection->executeStatement(
                'DELETE FROM animals WHERE id = :id',
                ['id' => $animalId->value()]
            );
        }
    }
}
