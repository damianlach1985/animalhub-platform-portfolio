<?php

declare(strict_types=1);

namespace App\AnimalManagement\Population\Infrastructure\Persistence\Doctrine\Repository;

use App\AnimalManagement\Population\Domain\Entity\Animal;
use App\AnimalManagement\Population\Domain\Repository\AnimalRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineAnimalRepository implements AnimalRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function save(Animal $animal): void
    {
        $this->entityManager->persist($animal);
    }
}
