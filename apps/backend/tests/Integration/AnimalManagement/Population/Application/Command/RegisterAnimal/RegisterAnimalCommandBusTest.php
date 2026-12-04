<?php

declare(strict_types=1);

namespace App\Tests\Integration\AnimalManagement\Population\Application\Command\RegisterAnimal;

use App\AnimalManagement\Population\Application\Command\RegisterAnimal\RegisterAnimalCommand;
use App\AnimalManagement\Population\Domain\Entity\Animal;
use App\AnimalManagement\Population\Domain\ValueObject\AnimalIdentityId;
use App\AnimalManagement\Population\Domain\ValueObject\AnimalRecordStatus;
use App\AnimalManagement\Population\Domain\ValueObject\SpeciesId;
use App\AnimalManagement\Population\Infrastructure\Identifier\SymfonyAnimalIdGenerator;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Uid\Uuid;

final class RegisterAnimalCommandBusTest extends KernelTestCase
{
    public function testCommandBusCommitsRegisteredAnimal(): void
    {
        self::bootKernel();

        $container = self::getContainer();

        $entityManager = $container->get(
            EntityManagerInterface::class
        );

        $connection = $entityManager->getConnection();

        // Nigdy nie zapisujemy danych testowych do bazy developerskiej.
        self::assertSame(
            'animalhub_test',
            $connection->fetchOne('SELECT current_database()')
        );

        $bus = $container->get(MessageBusInterface::class);

        $identityId = AnimalIdentityId::fromString(Uuid::v7()->toRfc4122());
        $animalId = (new SymfonyAnimalIdGenerator())->generate();

        $workspaceId = WorkspaceId::fromString(
            '019b18a0-17e7-7ae0-8c2e-25caf5a88bb4'
        );

        $speciesId = SpeciesId::fromString(
            '019b18a0-17e7-7ae0-8c2e-25caf5a88bb5'
        );

        $command = new RegisterAnimalCommand(
            animalId: $animalId,
            identityId: $identityId,
            workspaceId: $workspaceId,
            speciesId: $speciesId,
            name: 'Azazel',
        );

        self::assertFalse($connection->isTransactionActive());

        try {
            // Messenger wywołuje handler i middleware transakcyjne.
            $bus->dispatch($command);

            // Po dispatch() transakcja powinna być zatwierdzona.
            self::assertFalse($connection->isTransactionActive());

            // Wymuszamy odczyt z bazy, a nie z Identity Map.
            $entityManager->clear();

            $animal = $entityManager->find(
                Animal::class,
                $animalId
            );

            self::assertInstanceOf(Animal::class, $animal);

            self::assertTrue(
                $animal->id()->equals($animalId)
            );

            self::assertTrue(
                $animal->workspaceId()->equals($workspaceId)
            );

            self::assertTrue(
                $animal->speciesId()->equals($speciesId)
            );

            self::assertTrue($animal->identityId()->equals($identityId));
            self::assertSame(AnimalRecordStatus::ACTIVE, $animal->status());
            self::assertSame('Azazel', $animal->name());
        } finally {
            // Sprzątamy wyłącznie rekord utworzony przez ten test.
            $connection->executeStatement(
                'DELETE FROM animals WHERE id = :id',
                ['id' => $animalId->value()]
            );
        }
    }
}
