<?php

namespace App\Tests\Functional;

use App\Entity\Book;
use App\Entity\Review;
use PHPUnit\Framework\Attributes\TestWith;

final class ReviewTest extends ApiTestCase
{
    public function testCreateAReviewUpdatesTheRatingOfTheBook(): void
    {
        $book = $this->createBook('Dune');
        $this->createReview($this->createUser('ana@example.com'), $book, 6);
        $luis = $this->createUser('luis@example.com', displayName: 'Luis');

        $response = $this->request('POST', '/api/books/'.$book->getId().'/reviews', ['rating' => 9, 'body' => '  A classic.  '], $luis);

        self::assertResponseStatusCodeSame(201);
        self::assertSame(9, $response['rating']);
        self::assertSame('A classic.', $response['body']);
        self::assertSame(['id' => $luis->getId(), 'displayName' => 'Luis'], $response['author']);
        self::assertSame($book->getId(), $response['bookId']);

        $book = $this->entityManager()->find(Book::class, $book->getId());
        self::assertSame(7.5, $book->getAverageRating());
        self::assertSame(2, $book->getRatingsCount());
    }

    public function testAUserCanReviewABookOnlyOnce(): void
    {
        $user = $this->createUser();
        $book = $this->createBook('Dune');
        $this->createReview($user, $book, 8);

        $this->request('POST', '/api/books/'.$book->getId().'/reviews', ['rating' => 9, 'body' => 'Again.'], $user);

        self::assertResponseStatusCodeSame(409);
        self::assertSame(1, $this->entityManager()->getRepository(Review::class)->count());
    }

    /**
     * @param array<string, mixed> $payload
     */
    #[TestWith([['rating' => 0, 'body' => 'Too low.'], 'rating'])]
    #[TestWith([['rating' => 11, 'body' => 'Too high.'], 'rating'])]
    #[TestWith([['body' => 'No rating.'], 'rating'])]
    #[TestWith([['rating' => 5, 'body' => '   '], 'body'])]
    #[TestWith([['rating' => 5], 'body'])]
    public function testCreateValidatesThePayload(array $payload, string $invalidProperty): void
    {
        $book = $this->createBook('Dune');

        $response = $this->request('POST', '/api/books/'.$book->getId().'/reviews', $payload, $this->createUser());

        self::assertResponseStatusCodeSame(422);
        self::assertSame([$invalidProperty], self::violationPaths($response));
    }

    public function testCreateRequiresAToken(): void
    {
        $book = $this->createBook('Dune');

        $this->request('POST', '/api/books/'.$book->getId().'/reviews', ['rating' => 9, 'body' => 'A classic.']);

        self::assertResponseStatusCodeSame(401);
    }

    public function testReviewAnUnknownBook(): void
    {
        $this->request('POST', '/api/books/999999/reviews', ['rating' => 9, 'body' => 'A classic.'], $this->createUser());

        self::assertResponseStatusCodeSame(404);
    }

    public function testTheAuthorCanEditTheReview(): void
    {
        $clock = self::mockTime('2026-12-01 10:00:00');
        $user = $this->createUser();
        $book = $this->createBook('Dune');
        $review = $this->createReview($user, $book, 4, 'Boring.');
        $clock->sleep(3600);

        $response = $this->request('PATCH', '/api/reviews/'.$review->getId(), ['rating' => 8], $user);

        self::assertResponseIsSuccessful();
        self::assertSame(8, $response['rating']);
        self::assertSame('Boring.', $response['body']);
        self::assertSame('2026-12-01T10:00:00+00:00', $response['createdAt']);
        self::assertSame('2026-12-01T11:00:00+00:00', $response['updatedAt']);
        self::assertSame(8.0, $this->entityManager()->find(Book::class, $book->getId())->getAverageRating());
    }

    public function testUpdateValidatesThePayload(): void
    {
        $user = $this->createUser();
        $review = $this->createReview($user, $this->createBook('Dune'), 4);

        $this->request('PATCH', '/api/reviews/'.$review->getId(), [], $user);
        self::assertResponseStatusCodeSame(422);

        $this->request('PATCH', '/api/reviews/'.$review->getId(), ['rating' => 12], $user);
        self::assertResponseStatusCodeSame(422);
    }

    public function testTheAuthorCanDeleteTheReview(): void
    {
        $user = $this->createUser();
        $book = $this->createBook('Dune');
        $review = $this->createReview($user, $book, 4);

        $this->request('DELETE', '/api/reviews/'.$review->getId(), as: $user);

        self::assertResponseStatusCodeSame(204);
        $book = $this->entityManager()->find(Book::class, $book->getId());
        self::assertNull($book->getAverageRating());
        self::assertSame(0, $book->getRatingsCount());
    }

    public function testOtherUsersCannotEditOrDeleteTheReview(): void
    {
        $review = $this->createReview($this->createUser('ana@example.com'), $this->createBook('Dune'), 4, 'Boring.');
        $luis = $this->createUser('luis@example.com');

        $this->request('PATCH', '/api/reviews/'.$review->getId(), ['rating' => 10], $luis);
        self::assertResponseStatusCodeSame(403);

        $this->request('DELETE', '/api/reviews/'.$review->getId(), as: $luis);
        self::assertResponseStatusCodeSame(403);

        $review = $this->entityManager()->find(Review::class, $review->getId());
        self::assertSame(4, $review->getRating());
    }

    public function testListReviewsOfABook(): void
    {
        $clock = self::mockTime('2026-12-01 10:00:00');
        $book = $this->createBook('Dune');
        foreach (['a', 'b', 'c'] as $name) {
            $this->createReview($this->createUser($name.'@example.com', displayName: $name), $book, 5, 'By '.$name);
            $clock->sleep(60);
        }
        $this->createReview($this->createUser('other@example.com'), $this->createBook('Emma'), 5);

        $response = $this->request('GET', '/api/books/'.$book->getId().'/reviews?limit=2&page=1');

        self::assertResponseIsSuccessful();
        self::assertSame(['By c', 'By b'], array_column($response['items'], 'body'));
        self::assertSame(3, $response['total']);
        self::assertSame(2, $response['pages']);

        $response = $this->request('GET', '/api/books/'.$book->getId().'/reviews?limit=2&page=2');
        self::assertSame(['By a'], array_column($response['items'], 'body'));
    }
}
