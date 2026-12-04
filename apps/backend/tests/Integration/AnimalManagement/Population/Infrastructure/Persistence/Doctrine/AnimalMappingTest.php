<?php

declare(strict_types=1);

namespace App\Tests\Integration\AnimalManagement\Population\Infrastructure\Persistence\Doctrine;

use App\AnimalManagement\Population\Domain\Entity\Animal;
use App\AnimalManagement\Population\Domain\ValueObject\AnimalId;
use App\AnimalManagement\Population\Domain\ValueObject\AnimalIdentityId;
use App\AnimalManagement\Population\Domain\ValueObject\AnimalRecordStatus;
use App\AnimalManagement\Population\Domain\ValueObject\SpeciesId;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

final class AnimalMappingTest extends KernelTestCase
{
    public function testPersistsAndRestoresAnimal(): void
    {
        self::bootKernel();

        $entityManager = self::getContainer()->get(
            EntityManagerInterface::class
        );

        $connection = $entityManager->getConnection();

        // Zabezpieczenie przed zapisem do bazy developerskiej.
        self::assertSame(
            'animalhub_test',
            $connection->fetchOne('SELECT current_database()')
        );

        $identityId = AnimalIdentityId::fromString(Uuid::v7()->toRfc4122());
        $animalId = AnimalId::fromString(
            '019b18a0-17e7-7ae0-8c2e-25caf5a88bb3'
        );

        $workspaceId = WorkspaceId::fromString(
            '019b18a0-17e7-7ae0-8c2e-25caf5a88bb4'
        );

        $speciesId = SpeciesId::fromString(
            '019b18a0-17e7-7ae0-8c2e-25caf5a88bb5'
        );

        $connection->beginTransaction();

        try {
            $animal = Animal::register(
                id: $animalId,
                identityId: $identityId,
                workspaceId: $workspaceId,
                speciesId: $speciesId,
                name: 'Azazel',
            );

            // 1. Zapis
            $entityManager->persist($animal);
            $entityManager->flush();

            // 2. Usunięcie encji z pamięci EntityManager
            $entityManager->clear();

            // 3. Ponowny odczyt z PostgreSQL
            $loadedAnimal = $entityManager->find(
                Animal::class,
                $animalId,
            );

            // 4. Weryfikacja odtworzonego obiektu
            self::assertInstanceOf(Animal::class, $loadedAnimal);

            self::assertTrue(
                $loadedAnimal->id()->equals($animalId)
            );

            self::assertTrue(
                $loadedAnimal->workspaceId()->equals($workspaceId)
            );

            self::assertTrue(
                $loadedAnimal->speciesId()->equals($speciesId)
            );

            self::assertTrue($loadedAnimal->identityId()->equals($identityId));
            self::assertSame(AnimalRecordStatus::ACTIVE, $loadedAnimal->status());
            self::assertSame('Azazel', $loadedAnimal->name());

            self::assertNotSame($animal, $loadedAnimal);
        } finally {
            $entityManager->clear();

            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
        }
    }
}
