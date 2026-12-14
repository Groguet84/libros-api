<?php

namespace App\Dto\Output;

use App\Entity\Book;

final readonly class BookDetailOutput
{
    /**
     * @param PageOutput<ReviewOutput> $reviews the first page of reviews, most recent first
     */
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
        public ?string $synopsis,
        public ?float $averageRating,
        public int $ratingsCount,
        public \DateTimeImmutable $createdAt,
        public PageOutput $reviews,
    ) {
    }

    /**
     * @param PageOutput<ReviewOutput> $reviews
     */
    public static function fromEntity(Book $book, PageOutput $reviews): self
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
            $book->getSynopsis(),
            $book->getAverageRating(),
            $book->getRatingsCount(),
            $book->getCreatedAt(),
            $reviews,
        );
    }
}
