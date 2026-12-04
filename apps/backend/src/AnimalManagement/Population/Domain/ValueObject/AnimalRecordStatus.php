<?php

declare(strict_types=1);

namespace App\AnimalManagement\Population\Domain\ValueObject;

enum AnimalRecordStatus: string
{
    case ACTIVE = 'active';
    case TRANSFERRED_OUT = 'transferred_out';
}
