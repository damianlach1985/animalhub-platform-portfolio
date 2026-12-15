<?php

declare(strict_types=1);

namespace App\AnimalManagement\Population\Infrastructure\Preview;

final class PreviewRateExceeded extends \RuntimeException
{
    public function __construct(public readonly int $retryAfter)
    {
        parent::__construct('Animal preview rate limit exceeded.');
    }
}
