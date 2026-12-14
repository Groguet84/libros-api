<?php

namespace App\Tests\Functional;

use App\Entity\Book;
use App\Tests\GoogleBooks\GoogleBooksMockResponseFactory;
use App\Tests\OpenLibrary\OpenLibraryMockResponseFactory;
use PHPUnit\Framework\Attributes\TestWith;

final class BookImportTest extends ApiTestCase
{
    public function testImportByWorkKey(): void
    {
        $response = $this->request('POST', '/api/books', ['workKey' => 'OL27513W'], $this->createUser());

        self::assertResponseStatusCodeSame(201);
        self::assertResponseHeaderSame('Location', '/api/books/'.$response['id']);
        self::assertSame('OL27513W', $response['workKey']);
        self::assertSame('The Fellowship of the Ring', $response['title']);
        self::assertSame('J.R.R. Tolkien', $response['author']);
        self::assertSame(1954, $response['publishedYear']);
        self::assertSame(492, $response['pageCount']);
        self::assertSame('Quality Paperback Book Club', $response['publisher']);
        self::assertSame('https://covers.openlibrary.org/b/id/14627060-L.jpg', $response['coverUrl']);
        self::assertNull($response['isbn13']);
        self::assertNull($response['averageRating']);
        self::assertSame(0, $response['ratingsCount']);

        $book = $this->entityManager()->find(Book::class, $response['id']);
        self::assertStringStartsWith('En la Comarca', $book->getSynopsis(), 'The synopsis of the Spanish edition in Google Books');
        self::assertSame(['9788445071403'], GoogleBooksMockResponseFactory::$requests);
    }

    public function testImportByIsbnTakesTheSynopsisFromGoogleBooks(): void
    {
        $response = $this->request('POST', '/api/books', ['isbn' => '9788445071403'], $this->createUser());

        self::assertResponseStatusCodeSame(201);
        self::assertSame('9788445071403', $response['isbn13']);
        self::assertSame('Minotauro', $response['publisher']);

        $book = $this->entityManager()->find(Book::class, $response['id']);
        self::assertStringStartsWith('En la Comarca', $book->getSynopsis());
    }

    public function testImportTakesTheSynopsisFromOpenLibraryWhenGoogleBooksHasNone(): void
    {
        $response = $this->request('POST', '/api/books', ['isbn' => '9780261103573'], $this->createUser());

        self::assertResponseStatusCodeSame(201);
        self::assertSame(['9780261103573'], GoogleBooksMockResponseFactory::$requests);

        $book = $this->entityManager()->find(Book::class, $response['id']);
        self::assertStringStartsWith('One Ring to rule them all', $book->getSynopsis());
    }

    public function testImportWorksWhenGoogleBooksIsUnavailable(): void
    {
        GoogleBooksMockResponseFactory::$quotaExceeded = true;

        $response = $this->request('POST', '/api/books', ['workKey' => 'OL27513W'], $this->createUser());

        self::assertResponseStatusCodeSame(201);
        $book = $this->entityManager()->find(Book::class, $response['id']);
        self::assertStringStartsWith('One Ring to rule them all', $book->getSynopsis());
    }

    public function testImportByIsbnUsesTheDataOfTheEdition(): void
    {
        $response = $this->request('POST', '/api/books', ['isbn' => '0-261-10357-1'], $this->createUser());

        self::assertResponseStatusCodeSame(201);
        self::assertSame('OL27513W', $response['workKey']);
        self::assertSame('9780261103573', $response['isbn13']);
        self::assertSame('HarperCollins Publishers', $response['publisher']);
        self::assertSame(416, $response['pageCount']);
        self::assertSame('https://covers.openlibrary.org/b/id/8311423-L.jpg', $response['coverUrl']);
    }

    public function testImportingTheSameWorkTwiceReturnsTheExistingBook(): void
    {
        $user = $this->createUser();
        $first = $this->request('POST', '/api/books', ['workKey' => 'OL27513W'], $user);
        OpenLibraryMockResponseFactory::reset();

        $second = $this->request('POST', '/api/books', ['workKey' => 'OL27513W'], $user);

        self::assertResponseStatusCodeSame(200);
        self::assertSame($first['id'], $second['id']);
        self::assertSame([], OpenLibraryMockResponseFactory::$requests);
        self::assertSame(1, $this->entityManager()->getRepository(Book::class)->count());
    }

    public function testImportingAnEditionOfAnImportedWorkReturnsTheExistingBook(): void
    {
        $user = $this->createUser();
        $byWork = $this->request('POST', '/api/books', ['workKey' => 'OL27513W'], $user);
        OpenLibraryMockResponseFactory::reset();

        $byIsbn = $this->request('POST', '/api/books', ['isbn' => '9780261103573'], $user);

        self::assertResponseStatusCodeSame(200);
        self::assertSame($byWork['id'], $byIsbn['id']);
        self::assertSame(['/isbn/9780261103573.json'], OpenLibraryMockResponseFactory::$requests);
        self::assertSame(1, $this->entityManager()->getRepository(Book::class)->count());
    }

    public function testImportingAnImportedIsbnMakesNoRequest(): void
    {
        $user = $this->createUser();
        $first = $this->request('POST', '/api/books', ['isbn' => '9780261103573'], $user);
        OpenLibraryMockResponseFactory::reset();

        $second = $this->request('POST', '/api/books', ['isbn' => '0261103571'], $user);

        self::assertResponseStatusCodeSame(200);
        self::assertSame($first['id'], $second['id']);
        self::assertSame([], OpenLibraryMockResponseFactory::$requests);
    }

    public function testImportAnUnknownBook(): void
    {
        $this->request('POST', '/api/books', ['workKey' => 'OL123W'], $this->createUser());

        self::assertResponseStatusCodeSame(404);
    }

    public function testImportWhenOpenLibraryIsDown(): void
    {
        $this->request('POST', '/api/books', ['workKey' => OpenLibraryMockResponseFactory::UNAVAILABLE_WORK_KEY], $this->createUser());

        self::assertResponseStatusCodeSame(502);
        self::assertSame(0, $this->entityManager()->getRepository(Book::class)->count());
    }

    /**
     * @param array<string, string> $payload
     */
    #[TestWith([[]])]
    #[TestWith([['workKey' => 'OL27513W', 'isbn' => '9780261103573']])]
    #[TestWith([['workKey' => '/works/OL27513W']])]
    #[TestWith([['isbn' => '9780261103574']])]
    public function testImportValidatesThePayload(array $payload): void
    {
        $this->request('POST', '/api/books', $payload, $this->createUser());

        self::assertResponseStatusCodeSame(422);
    }

    public function testImportRequiresAToken(): void
    {
        $this->request('POST', '/api/books', ['workKey' => 'OL27513W']);

        self::assertResponseStatusCodeSame(401);
    }
}
