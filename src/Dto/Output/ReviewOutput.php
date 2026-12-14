<?php

namespace App\Dto\Output;

use App\Entity\Review;

final readonly class ReviewOutput
{
    public function __construct(
        public int $id,
        public int $bookId,
        public AuthorOutput $author,
        public int $rating,
        public string $body,
        public \DateTimeImmutable $createdAt,
        public \DateTimeImmutable $updatedAt,
    ) {
    }

    public static function fromEntity(Review $review): self
    {
        return new self(
            $review->getId(),
            $review->getBook()->getId(),
            AuthorOutput::fromEntity($review->getUser()),
            $review->getRating(),
            $review->getBody(),
            $review->getCreatedAt(),
            $review->getUpdatedAt(),
        );
    }
}
