<?php

namespace App\Dto\Output;

use App\Entity\Book;

/**
 * A book in a list. BookDetailOutput adds the synopsis and the reviews.
 */
final readonly class BookOutput
{
    public function __construct(
        public int $id,
        public string $workKey,
        public ?string $isbn13,
        public string $title,
        public ?string $author,
        public ?string $coverUrl,
        public ?string $publisher,
        public ?int $publishedYear,
        public ?int $pageCount,
        public ?float $averageRating,
        public int $ratingsCount,
        public \DateTimeImmutable $createdAt,
    ) {
    }

    public static function fromEntity(Book $book): self
    {
        return new self(
            $book->getId(),
            $book->getWorkKey(),
            $book->getIsbn13(),
            $book->getTitle(),
            $book->getAuthor(),
            $book->getCoverUrl(),
            $book->getPublisher(),
            $book->getPublishedYear(),
            $book->getPageCount(),
            $book->getAverageRating(),
            $book->getRatingsCount(),
            $book->getCreatedAt(),
        );
    }
}
