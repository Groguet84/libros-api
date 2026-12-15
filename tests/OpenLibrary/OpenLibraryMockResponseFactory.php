<?php

namespace App\Tests\OpenLibrary;

use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Replaces Open Library in the tests with responses recorded in tests/fixtures/openlibrary/.
 * A request with no fixture gets a 404 response, as Open Library returns for an unknown work or ISBN.
 */
final class OpenLibraryMockResponseFactory
{
    /** A work id that makes the mock answer with a server error. */
    public const UNAVAILABLE_WORK_KEY = 'OL0W';

    private const FIXTURES = [
        '/isbn/9780261103573.json' => 'edition_9780261103573.json',
        '/isbn/9788445071403.json' => 'edition_9788445071403.json',
        '/works/OL27513W.json' => 'work_OL27513W.json',
        '/search.json?q=key:/works/OL27513W' => 'search_work_OL27513W.json',
        '/search.json?isbn=9780261103573' => 'search_isbn_9780261103573.json',
        '/search.json?title=cien años de soledad' => 'search_title_cien_anos_de_soledad.json',
    ];

    /** @var list<string> the requests made since the last reset(), as "path?criteria" */
    public static array $requests = [];

    public static function reset(): void
    {
        self::$requests = [];
    }

    /**
     * @param array<string, mixed> $options
     */
    public function __invoke(string $method, string $url, array $options = []): ResponseInterface
    {
        $path = rawurldecode(parse_url($url, \PHP_URL_PATH) ?? '');
        parse_str(parse_url($url, \PHP_URL_QUERY) ?? '', $query);

        $request = $path;
        foreach (['q', 'isbn', 'title'] as $criterion) {
            if (isset($query[$criterion])) {
                $request .= '?'.$criterion.'='.$query[$criterion];
                break;
            }
        }
        self::$requests[] = $request;

        if ('/works/'.self::UNAVAILABLE_WORK_KEY.'.json' === $path) {
            return new MockResponse('Service Unavailable', ['http_code' => 503]);
        }

        if (!isset(self::FIXTURES[$request])) {
            return new MockResponse('{"error": "notfound"}', ['http_code' => 404]);
        }

        $body = file_get_contents(__DIR__.'/../fixtures/openlibrary/'.self::FIXTURES[$request]);

        // Open Library returns the "editions" subfield only when "fields" contains "editions" itself.
        if ('/search.json' === $path && !\in_array('editions', explode(',', $query['fields'] ?? ''), true)) {
            $search = json_decode($body, true);
            foreach ($search['docs'] as &$doc) {
                unset($doc['editions']);
            }
            $body = json_encode($search);
        }

        return new MockResponse($body, ['response_headers' => ['content-type' => 'application/json']]);
    }
}
