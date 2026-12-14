<?php

namespace App\Tests\Functional;

final class OpenLibrarySearchTest extends ApiTestCase
{
    public function testSearchByTitle(): void
    {
        $response = $this->request('GET', '/api/openlibrary/search?q='.urlencode('cien años de soledad'), as: $this->createUser());

        self::assertResponseIsSuccessful();
        self::assertCount(3, $response['items']);
        self::assertSame([
            'workKey' => 'OL274505W',
            'title' => 'Cien años de soledad',
            'author' => 'Gabriel García Márquez',
            'publishedYear' => 1967,
            'coverUrl' => 'https://covers.openlibrary.org/b/id/12627383-L.jpg',
            'bookId' => null,
        ], $response['items'][0]);
    }

    public function testNamesAreNormalizedToNfc(): void
    {
        $response = $this->request('GET', '/api/openlibrary/search?q='.urlencode('cien años de soledad'), as: $this->createUser());

        // Open Library returns this name decomposed: "García".
        self::assertSame('Juan Manuel García Ramos', $response['items'][1]['author']);
    }

    public function testSearchByIsbnMarksTheImportedBooks(): void
    {
        $book = $this->createBook('The Fellowship of the Ring', workKey: 'OL27513W');

        $response = $this->request('GET', '/api/openlibrary/search?q=978-0-261-10357-3', as: $this->createUser());

        self::assertResponseIsSuccessful();
        self::assertCount(1, $response['items']);
        self::assertSame($book->getId(), $response['items'][0]['bookId']);
    }

    public function testSearchRequiresAQuery(): void
    {
        $this->request('GET', '/api/openlibrary/search?q=a', as: $this->createUser());

        self::assertResponseStatusCodeSame(422);
    }

    public function testSearchRequiresAToken(): void
    {
        $this->request('GET', '/api/openlibrary/search?q=tolkien');

        self::assertResponseStatusCodeSame(401);
    }
}
