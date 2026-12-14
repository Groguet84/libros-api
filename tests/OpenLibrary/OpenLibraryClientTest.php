<?php

namespace App\Tests\OpenLibrary;

use App\OpenLibrary\BookNotFoundException;
use App\OpenLibrary\Edition;
use App\OpenLibrary\OpenLibraryClient;
use App\OpenLibrary\OpenLibraryUnavailableException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class OpenLibraryClientTest extends TestCase
{
    private OpenLibraryClient $client;

    protected function setUp(): void
    {
        OpenLibraryMockResponseFactory::reset();
        $this->client = new OpenLibraryClient(new MockHttpClient(new OpenLibraryMockResponseFactory(), 'https://openlibrary.org'));
    }

    public function testSearchByIsbn10UsesTheIsbn13(): void
    {
        $results = $this->client->search('0261103571');

        self::assertSame(['/search.json?isbn=9780261103573'], OpenLibraryMockResponseFactory::$requests);
        self::assertSame('OL27513W', $results[0]->workKey);
    }

    public function testFetchEditionIgnoresRemovedCovers(): void
    {
        $edition = $this->client->fetchEdition('9780261103573');

        self::assertEquals(
            new Edition('OL27513W', '9780261103573', 'HarperCollins Publishers', 1997, 416, 'https://covers.openlibrary.org/b/id/8311423-L.jpg'),
            $edition,
        );
    }

    public function testFetchBookReadsTheDescriptionObject(): void
    {
        $book = $this->client->fetchBook('OL27513W');

        self::assertSame('The Fellowship of the Ring', $book->title);
        self::assertStringStartsWith('One Ring to rule them all', $book->synopsis);
    }

    public function testFetchBookAcceptsADescriptionString(): void
    {
        $client = new OpenLibraryClient(new MockHttpClient([
            new MockResponse('{"key": "/works/OL1W", "title": "A title", "description": "A plain description.", "covers": [-1]}'),
            new MockResponse('{"numFound": 0, "docs": []}'),
        ], 'https://openlibrary.org'));

        $book = $client->fetchBook('OL1W');

        self::assertSame('A plain description.', $book->synopsis);
        self::assertNull($book->author);
        self::assertNull($book->coverUrl);
    }

    public function testFetchBookGivesTheIsbnOfASpanishEdition(): void
    {
        $book = $this->client->fetchBook('OL27513W');

        self::assertNull($book->isbn13);
        self::assertSame('9788445071403', $book->spanishEditionIsbn);
    }

    public function testFindSpanishEditionIsbn(): void
    {
        self::assertSame('9788445071403', $this->client->findSpanishEditionIsbn('OL27513W'));
        self::assertSame(['/search.json?q=key:/works/OL27513W'], OpenLibraryMockResponseFactory::$requests);
    }

    public function testAnEditionInAnotherLanguageIsNotASpanishEdition(): void
    {
        // Open Library returns the edition that matches the language best, even when no edition is in Spanish.
        $client = new OpenLibraryClient(new MockHttpClient(
            new MockResponse('{"docs": [{"key": "/works/OL1W", "editions": {"docs": [{"language": ["eng"], "isbn": ["9780261103573"]}]}}]}'),
            'https://openlibrary.org',
        ));

        self::assertNull($client->findSpanishEditionIsbn('OL1W'));
    }

    public function testUnknownWork(): void
    {
        $this->expectException(BookNotFoundException::class);

        $this->client->fetchBook('OL123W');
    }

    public function testServerError(): void
    {
        $this->expectException(OpenLibraryUnavailableException::class);

        $this->client->fetchBook(OpenLibraryMockResponseFactory::UNAVAILABLE_WORK_KEY);
    }
}
