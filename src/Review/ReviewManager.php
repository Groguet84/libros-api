<?php

namespace App\Review;

use App\Entity\Book;
use App\Entity\Review;
use App\Entity\User;
use App\Repository\ReviewRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;

/**
 * Writes reviews and keeps the average rating and the ratings count of the book in sync.
 */
final class ReviewManager
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ReviewRepository $reviewRepository,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * @throws DuplicateReviewException when the user already reviewed this book
     */
    public function create(User $user, Book $book, int $rating, string $body): Review
    {
        if (null !== $this->reviewRepository->findOneByUserAndBook($user, $book)) {
            throw new DuplicateReviewException('You already reviewed this book. Edit your review instead.');
        }

        $review = new Review($user, $book, $rating, $body, $this->clock->now());

        try {
            $this->entityManager->wrapInTransaction(function () use ($review, $book): void {
                $this->lockBook($book);
                $this->entityManager->persist($review);
                $this->entityManager->flush();
                $this->refreshRatings($book);
            });
        } catch (UniqueConstraintViolationException $e) {
            // Another request created the same review between the check above and the insert.
            throw new DuplicateReviewException('You already reviewed this book. Edit your review instead.', previous: $e);
        }

        return $review;
    }

    public function update(Review $review, ?int $rating, ?string $body): void
    {
        $this->entityManager->wrapInTransaction(function () use ($review, $rating, $body): void {
            $this->lockBook($review->getBook());
            $review->update($rating, $body, $this->clock->now());
            $this->entityManager->flush();
            $this->refreshRatings($review->getBook());
        });
    }

    public function delete(Review $review): void
    {
        $this->entityManager->wrapInTransaction(function () use ($review): void {
            $this->lockBook($review->getBook());
            $this->entityManager->remove($review);
            $this->entityManager->flush();
            $this->refreshRatings($review->getBook());
        });
    }

    /**
     * Two reviews of the same book written at the same time would each compute the average without the other one.
     */
    private function lockBook(Book $book): void
    {
        $this->entityManager->lock($book, LockMode::PESSIMISTIC_WRITE);
    }

    private function refreshRatings(Book $book): void
    {
        $stats = $this->reviewRepository->getRatingStats($book);
        $book->updateRatings($stats['average'], $stats['count']);
        $this->entityManager->flush();
    }
}
