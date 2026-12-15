<?php

namespace App\Tests\GoogleBooks;

use App\GoogleBooks\GoogleBooksClient;
use App\GoogleBooks\GoogleBooksUnavailableException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class GoogleBooksClientTest extends TestCase
{
    protected function setUp(): void
    {
        GoogleBooksMockResponseFactory::reset();
    }

    public function testFindDescriptionConvertsTheHtmlToText(): void
    {
        $description = $this->client()->findDescription('9788445071403');

        self::assertSame(
            "En la Comarca, el hobbit Frodo Bolsón recibe un anillo de su tío Bilbo.\n\nPrimera parte de El Señor de los Anillos.\nTexto de prueba & ejemplo.",
            $description,
        );
    }

    public function testFindDescriptionInARecordedResponse(): void
    {
        $description = $this->client()->findDescription('9788466363402');

        self::assertStringStartsWith('Dune es la primera novela de la serie homónima «Dune» de Frank Herbert', $description);
    }

    public function testTheRequestContainsTheIsbnAndTheKey(): void
    {
        $response = new MockResponse('{"totalItems": 0}');

        (new GoogleBooksClient(new MockHttpClient($response, 'https://www.googleapis.com'), 'test-key'))->findDescription('9788445071403');

        self::assertSame('https://www.googleapis.com/books/v1/volumes?q=isbn:9788445071403&key=test-key', $response->getRequestUrl());
    }

    public function testUnknownIsbn(): void
    {
        self::assertNull($this->client()->findDescription('9780261103573'));
    }

    public function testAVolumeWithAnotherIsbnIsIgnored(): void
    {
        $client = $this->clientReturning([
            'industryIdentifiers' => [['type' => 'ISBN_13', 'identifier' => '9780261103573']],
            'description' => 'The description of another edition.',
        ]);

        self::assertNull($client->findDescription('9788445071403'));
    }

    public function testAVolumeWithoutIsbnIsIgnored(): void
    {
        // Google Books returned this volume, another book by the same author, for the ISBN of "Patria".
        $client = $this->clientReturning([
            'industryIdentifiers' => [['type' => 'OTHER', 'identifier' => 'UOM:39015066819130']],
            'description' => 'Un sobrecogedor testimonio literario sobre el espinoso tema de la violencia etarra.',
        ]);

        self::assertNull($client->findDescription('9788483103456'));
    }

    public function testAnIsbn10MatchesTheIsbn13(): void
    {
        $client = $this->clientReturning([
            'industryIdentifiers' => [['type' => 'ISBN_10', 'identifier' => '8445071408']],
            'language' => 'es',
            'description' => 'Una descripción.',
        ]);

        self::assertSame('Una descripción.', $client->findDescription('9788445071403'));
    }

    public function testAVolumeInAnotherLanguageIsIgnored(): void
    {
        // Open Library marks this English edition of "Cien años de soledad" as an edition in Spanish.
        $client = $this->clientReturning([
            'industryIdentifiers' => [['type' => 'ISBN_13', 'identifier' => '9780141184999']],
            'language' => 'en',
            'description' => "Gabriel Garcia Marquez's great masterpiece is the story of seven generations of the Buendia family.",
        ]);

        self::assertNull($client->findDescription('9780141184999'));
    }

    public function testAVolumeWithoutDescription(): void
    {
        $client = $this->clientReturning([
            'industryIdentifiers' => [['type' => 'ISBN_13', 'identifier' => '9788445071403']],
        ]);

        self::assertNull($client->findDescription('9788445071403'));
    }

    public function testWithoutApiKeyNoRequestIsMade(): void
    {
        $httpClient = new MockHttpClient(new GoogleBooksMockResponseFactory(), 'https://www.googleapis.com');

        self::assertNull((new GoogleBooksClient($httpClient, ''))->findDescription('9788445071403'));
        self::assertSame(0, $httpClient->getRequestsCount());
    }

    public function testQuotaExceeded(): void
    {
        GoogleBooksMockResponseFactory::$quotaExceeded = true;

        $this->expectException(GoogleBooksUnavailableException::class);

        $this->client()->findDescription('9788445071403');
    }

    private function client(): GoogleBooksClient
    {
        return new GoogleBooksClient(new MockHttpClient(new GoogleBooksMockResponseFactory(), 'https://www.googleapis.com'), 'test-key');
    }

    /**
     * @param array<string, mixed> $volumeInfo
     */
    private function clientReturning(array $volumeInfo): GoogleBooksClient
    {
        $response = new MockResponse(json_encode(['totalItems' => 1, 'items' => [['volumeInfo' => $volumeInfo]]]));

        return new GoogleBooksClient(new MockHttpClient($response, 'https://www.googleapis.com'), 'test-key');
    }
}
