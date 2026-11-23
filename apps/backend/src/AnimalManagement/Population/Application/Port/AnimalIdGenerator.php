<?php

declare(strict_types=1);

namespace App\AnimalManagement\Population\Application\Port;

use App\AnimalManagement\Population\Domain\ValueObject\AnimalId;

interface AnimalIdGenerator
{
    public function generate(): AnimalId;
}
