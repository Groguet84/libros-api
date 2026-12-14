<?php

namespace App\Tests;

use App\Tests\GoogleBooks\GoogleBooksMockResponseFactory;
use App\Tests\OpenLibrary\OpenLibraryMockResponseFactory;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Answers the HTTP requests of the app in the tests, so that the tests call no real API.
 */
final class MockResponseFactory
{
    /**
     * @param array<string, mixed> $options
     */
    public function __invoke(string $method, string $url, array $options = []): ResponseInterface
    {
        return match (parse_url($url, \PHP_URL_HOST)) {
            'openlibrary.org' => (new OpenLibraryMockResponseFactory())($method, $url, $options),
            'www.googleapis.com' => (new GoogleBooksMockResponseFactory())($method, $url, $options),
            default => throw new \LogicException(\sprintf('The tests have no mock response for "%s".', $url)),
        };
    }
}
