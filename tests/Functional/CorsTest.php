<?php

namespace App\Tests\Functional;

final class CorsTest extends ApiTestCase
{
    public function testPreflightFromLocalhostIsAllowed(): void
    {
        $this->client->request('OPTIONS', '/api/books/1/reviews', server: [
            'HTTP_ORIGIN' => 'http://localhost:5173',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization, content-type',
        ]);

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Access-Control-Allow-Origin', 'http://localhost:5173');
        self::assertStringContainsString('POST', $this->client->getResponse()->headers->get('Access-Control-Allow-Methods'));
        self::assertStringContainsStringIgnoringCase('authorization', $this->client->getResponse()->headers->get('Access-Control-Allow-Headers'));
    }

    public function testAResponseToLocalhostExposesTheLocationHeader(): void
    {
        $this->client->request('GET', '/api/books', server: ['HTTP_ORIGIN' => 'http://127.0.0.1:8080']);

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Access-Control-Allow-Origin', 'http://127.0.0.1:8080');
        self::assertResponseHeaderSame('Access-Control-Expose-Headers', 'location');
    }

    public function testAnotherOriginIsNotAllowed(): void
    {
        $this->client->request('GET', '/api/books', server: ['HTTP_ORIGIN' => 'https://localhost.example.com']);

        self::assertResponseIsSuccessful();
        self::assertResponseNotHasHeader('Access-Control-Allow-Origin');
    }
}
