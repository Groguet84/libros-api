<?php

namespace App\Entity;

use App\Repository\BookRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BookRepository::class)]
#[ORM\Index(name: 'idx_book_average_rating', columns: ['average_rating'])]
#[ORM\Index(name: 'idx_book_created_at', columns: ['created_at'])]
class Book
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Open Library work id, such as "OL27513W". A work groups all the editions of a book. */
    #[ORM\Column(length: 20, unique: true)]
    private string $workKey;

    #[ORM\Column(length: 13, unique: true, nullable: true)]
    private ?string $isbn13;

    #[ORM\Column(length: 255)]
    private string $title;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $author;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $coverUrl;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $publisher;

    #[ORM\Column(type: Types::SMALLINT, nullable: true)]
    private ?int $publishedYear;

    #[ORM\Column(nullable: true)]
    private ?int $pageCount;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $synopsis;

    /** Kept in sync with the reviews by RatingAggregator, so that the list can be sorted by rating. */
    #[ORM\Column(nullable: true)]
    private ?float $averageRating = null;

    #[ORM\Column]
    private int $ratingsCount = 0;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        string $workKey,
        string $title,
        ?string $author,
        ?string $isbn13,
        ?string $coverUrl,
        ?string $publisher,
        ?int $publishedYear,
        ?int $pageCount,
        ?string $synopsis,
        \DateTimeImmutable $createdAt,
    ) {
        $this->workKey = $workKey;
        $this->title = $title;
        $this->author = $author;
        $this->isbn13 = $isbn13;
        $this->coverUrl = $coverUrl;
        $this->publisher = $publisher;
        $this->publishedYear = $publishedYear;
        $this->pageCount = $pageCount;
        $this->synopsis = $synopsis;
        $this->createdAt = $createdAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getWorkKey(): string
    {
        return $this->workKey;
    }

    public function getIsbn13(): ?string
    {
        return $this->isbn13;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getAuthor(): ?string
    {
        return $this->author;
    }

    public function getCoverUrl(): ?string
    {
        return $this->coverUrl;
    }

    public function getPublisher(): ?string
    {
        return $this->publisher;
    }

    public function getPublishedYear(): ?int
    {
        return $this->publishedYear;
    }

    public function getPageCount(): ?int
    {
        return $this->pageCount;
    }

    public function getSynopsis(): ?string
    {
        return $this->synopsis;
    }

    public function updateSynopsis(string $synopsis): void
    {
        $this->synopsis = $synopsis;
    }

    public function getAverageRating(): ?float
    {
        return $this->averageRating;
    }

    public function getRatingsCount(): int
    {
        return $this->ratingsCount;
    }

    public function updateRatings(?float $averageRating, int $ratingsCount): void
    {
        $this->averageRating = null === $averageRating ? null : round($averageRating, 2);
        $this->ratingsCount = $ratingsCount;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
