<?php

namespace App\Tests\Functional;

final class BookListTest extends ApiTestCase
{
    public function testShowABook(): void
    {
        $book = $this->createBook('Dune', 'Frank Herbert');
        $this->createReview($this->createUser('ana@example.com', displayName: 'Ana'), $book, 7, 'Long.');
        $this->createReview($this->createUser('luis@example.com'), $book, 10, 'Great.');

        $response = $this->request('GET', '/api/books/'.$book->getId());

        self::assertResponseIsSuccessful();
        self::assertSame('Dune', $response['title']);
        self::assertSame('Frank Herbert', $response['author']);
        self::assertSame(8.5, $response['averageRating']);
        self::assertSame(2, $response['ratingsCount']);
        self::assertArrayHasKey('synopsis', $response);
        self::assertSame(2, $response['reviews']['total']);
        self::assertEqualsCanonicalizing(['Long.', 'Great.'], array_column($response['reviews']['items'], 'body'));
        self::assertArrayNotHasKey('email', $response['reviews']['items'][0]['author']);
    }

    public function testShowAnUnknownBook(): void
    {
        $this->request('GET', '/api/books/999999');

        self::assertResponseStatusCodeSame(404);
    }

    public function testListTheMostRecentBooksFirstByDefault(): void
    {
        $clock = self::mockTime('2026-12-01 10:00:00');
        foreach (['Dune', 'Emma', 'Ulysses'] as $title) {
            $this->createBook($title);
            $clock->sleep(60);
        }

        $response = $this->request('GET', '/api/books');

        self::assertResponseIsSuccessful();
        self::assertSame(['Ulysses', 'Emma', 'Dune'], array_column($response['items'], 'title'));
        self::assertSame(['page' => 1, 'limit' => 20, 'total' => 3, 'pages' => 1], array_diff_key($response, ['items' => true]));
        self::assertArrayNotHasKey('synopsis', $response['items'][0]);
    }

    public function testSortByRatingPutsBooksWithFewVotesLast(): void
    {
        $ana = $this->createUser('ana@example.com');
        $luis = $this->createUser('luis@example.com');

        $this->createBook('Not rated');
        $this->createReview($ana, $this->createBook('One vote of 10'), 10);
        $good = $this->createBook('Two votes of 8');
        $this->createReview($ana, $good, 8);
        $this->createReview($luis, $good, 8);
        $bad = $this->createBook('Two votes of 3');
        $this->createReview($ana, $bad, 3);
        $this->createReview($luis, $bad, 3);

        $response = $this->request('GET', '/api/books?sort=rating');
        self::assertSame(
            ['One vote of 10', 'Two votes of 8', 'Two votes of 3', 'Not rated'],
            array_column($response['items'], 'title'),
        );

        $response = $this->request('GET', '/api/books?sort=rating&minVotes=2');
        self::assertSame(
            ['Two votes of 8', 'Two votes of 3', 'One vote of 10', 'Not rated'],
            array_column($response['items'], 'title'),
        );
    }

    public function testSearchByTitleOrAuthor(): void
    {
        $this->createBook('Cien años de soledad', 'Gabriel García Márquez');
        $this->createBook('El amor en los tiempos del cólera', 'Gabriel García Márquez');
        $this->createBook('Rayuela', 'Julio Cortázar');

        $response = $this->request('GET', '/api/books?q=garcia+marquez');
        self::assertEqualsCanonicalizing(
            ['Cien años de soledad', 'El amor en los tiempos del cólera'],
            array_column($response['items'], 'title'),
        );

        $response = $this->request('GET', '/api/books?q=rayuela');
        self::assertSame(['Rayuela'], array_column($response['items'], 'title'));

        $response = $this->request('GET', '/api/books?q=100%25');
        self::assertSame([], $response['items']);
    }

    public function testPagination(): void
    {
        foreach (range(1, 5) as $i) {
            $this->createBook('Book '.$i);
        }

        $response = $this->request('GET', '/api/books?limit=2&page=3');

        self::assertCount(1, $response['items']);
        self::assertSame(5, $response['total']);
        self::assertSame(3, $response['pages']);
    }

    public function testListValidatesTheQuery(): void
    {
        $this->request('GET', '/api/books?sort=title');
        self::assertResponseStatusCodeSame(422);

        $this->request('GET', '/api/books?page=0');
        self::assertResponseStatusCodeSame(422);

        $this->request('GET', '/api/books?limit=500');
        self::assertResponseStatusCodeSame(422);
    }
}
