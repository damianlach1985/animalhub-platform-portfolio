<?php

declare(strict_types=1);

namespace App\AnimalManagement\Population\Domain\Repository;

use App\AnimalManagement\Population\Domain\Entity\Animal;

interface AnimalRepository
{
    public function save(Animal $animal): void;
}
