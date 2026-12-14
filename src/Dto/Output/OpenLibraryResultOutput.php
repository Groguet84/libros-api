<?php

namespace App\Dto\Output;

use App\OpenLibrary\SearchResult;

final readonly class OpenLibraryResultOutput
{
    public function __construct(
        public string $workKey,
        public string $title,
        public ?string $author,
        public ?int $publishedYear,
        public ?string $coverUrl,
        /** The id of the book in this app, or null when the book was not imported yet. */
        public ?int $bookId,
    ) {
    }

    public static function fromSearchResult(SearchResult $result, ?int $bookId): self
    {
        return new self($result->workKey, $result->title, $result->author, $result->publishedYear, $result->coverUrl, $bookId);
    }
}
