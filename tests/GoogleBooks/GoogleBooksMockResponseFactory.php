<?php

namespace App\Tests\GoogleBooks;

use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Replaces Google Books in the tests with the responses in tests/fixtures/googlebooks/.
 * isbn_9788466363402.json is a recorded response. isbn_9788445071403.json was written by hand, to test the HTML in a
 * description: Google Books has no volume with this ISBN.
 * An ISBN with no fixture gets an empty result, as Google Books returns for an unknown ISBN.
 */
final class GoogleBooksMockResponseFactory
{
    private const FIXTURES = [
        '9788445071403' => 'isbn_9788445071403.json',
        '9788466363402' => 'isbn_9788466363402.json',
    ];

    /** @var list<string> the ISBNs requested since the last reset() */
    public static array $requests = [];

    /** When true, Google Books answers as when the daily quota is exceeded. */
    public static bool $quotaExceeded = false;

    public static function reset(): void
    {
        self::$requests = [];
        self::$quotaExceeded = false;
    }

    /**
     * @param array<string, mixed> $options
     */
    public function __invoke(string $method, string $url, array $options = []): ResponseInterface
    {
        parse_str(parse_url($url, \PHP_URL_QUERY) ?? '', $query);
        $isbn = preg_replace('/^isbn:/', '', $query['q'] ?? '');
        self::$requests[] = $isbn;

        if (self::$quotaExceeded) {
            return new MockResponse(
                '{"error": {"code": 429, "message": "Quota exceeded for quota metric \'Queries\' and limit \'Queries per day\'.", "status": "RESOURCE_EXHAUSTED"}}',
                ['http_code' => 429, 'response_headers' => ['content-type' => 'application/json']],
            );
        }

        $content = isset(self::FIXTURES[$isbn])
            ? file_get_contents(__DIR__.'/../fixtures/googlebooks/'.self::FIXTURES[$isbn])
            : '{"kind": "books#volumes", "totalItems": 0}';

        return new MockResponse($content, ['response_headers' => ['content-type' => 'application/json']]);
    }
}
