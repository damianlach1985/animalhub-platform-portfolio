<?php

declare(strict_types=1);

namespace App\AnimalManagement\Population\Infrastructure\Preview;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class FastApiPreviewClient
{
    public function __construct(
        #[Autowire(service: 'animal_preview.client')] private HttpClientInterface $http,
    ) {
    }

    /** @return array{name: ?string, species_query: ?string, weight_grams: ?int} */
    public function preview(string $text): array
    {
        $data = $this->http->request('POST', '/api/v1/animals/preview', [
            'json' => ['text' => $text],
            'timeout' => 9.0,
            'max_duration' => 10.0,
            'max_redirects' => 0,
        ])->toArray();

        $name = $data['name'] ?? null;
        $speciesQuery = $data['species_query'] ?? null;
        $weight = $data['weight_grams'] ?? null;
        if (!array_key_exists('weight_grams', $data) || (null !== $weight && (!is_int($weight) || $weight < 1))) {
            throw new \UnexpectedValueException('Invalid preview weight.');
        }

        foreach (['name' => $name, 'species_query' => $speciesQuery] as $field => $value) {
            if (!array_key_exists($field, $data)
                || (null !== $value && (!is_string($value) || '' === trim($value) || mb_strlen($value) > 255 || str_contains($value, "\0")))) {
                throw new \UnexpectedValueException('Invalid preview text field.');
            }
        }

        return ['name' => $name, 'species_query' => $speciesQuery, 'weight_grams' => $weight];
    }
}
