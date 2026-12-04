<?php

declare(strict_types=1);

namespace App\Tests\Integration\AnimalManagement\Population\Application\Command\RegisterAnimal;

use App\AnimalManagement\Population\Application\Command\RegisterAnimal\RegisterAnimalCommand;
use App\AnimalManagement\Population\Application\Command\RegisterAnimal\RegisterAnimalHandler;
use App\AnimalManagement\Population\Domain\Entity\Animal;
use App\AnimalManagement\Population\Domain\ValueObject\AnimalIdentityId;
use App\AnimalManagement\Population\Domain\ValueObject\AnimalRecordStatus;
use App\AnimalManagement\Population\Domain\ValueObject\SpeciesId;
use App\AnimalManagement\Population\Infrastructure\Identifier\SymfonyAnimalIdGenerator;
use App\AnimalManagement\Population\Infrastructure\Persistence\Doctrine\Repository\DoctrineAnimalRepository;
use App\Platform\Workspace\Domain\ValueObject\WorkspaceId;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

final class RegisterAnimalHandlerIntegrationTest extends KernelTestCase
{
    public function testRegistersAnimalInDatabase(): void
    {
        self::bootKernel();

        $entityManager = self::getContainer()->get(
            EntityManagerInterface::class
        );

        $connection = $entityManager->getConnection();

        // Chronimy bazę developerską przed zapisem testowym.
        self::assertSame(
            'animalhub_test',
            $connection->fetchOne('SELECT current_database()')
        );

        // ID generujemy przed utworzeniem komendy.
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

        $handler = new RegisterAnimalHandler(
            new DoctrineAnimalRepository($entityManager)
        );

        $connection->beginTransaction();

        try {
            // Handler wykonuje logikę i persist().
            $handler($command);

            // Ten test wywołuje handler bez Command Busa,
            // dlatego flush() wykonujemy ręcznie.
            $entityManager->flush();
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
            $entityManager->clear();

            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
        }
    }
}
