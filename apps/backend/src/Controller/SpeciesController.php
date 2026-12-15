<?php

declare(strict_types=1);

namespace App\Controller;

use App\AnimalManagement\SpeciesCatalog\SpeciesCatalog;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class SpeciesController
{
    #[Route('/api/v1/species', name: 'api_list_species', methods: ['GET'])]
    public function list(SpeciesCatalog $catalog): JsonResponse
    {
        return new JsonResponse($catalog->selectable());
    }
}
