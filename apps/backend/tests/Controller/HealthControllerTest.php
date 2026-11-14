<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HealthControllerTest extends WebTestCase
{
    public function testHealthEndpointReturnsOk(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/v1/health');

        self::assertResponseIsSuccessful();

        $response = $client->getResponse();

        self::assertSame(
            'application/json',
            $response->headers->get('Content-Type')
        );

        self::assertJsonStringEqualsJsonString(
            json_encode([
                'status' => 'ok',
                'service' => 'animalhub-backend',
            ], JSON_THROW_ON_ERROR),
            $response->getContent()
        );
    }
}
