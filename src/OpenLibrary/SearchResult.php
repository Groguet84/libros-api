<?php

namespace App\OpenLibrary;

final readonly class SearchResult
{
    public function __construct(
        public string $workKey,
        public string $title,
        public ?string $author,
        public ?int $publishedYear,
        public ?string $coverUrl,
    ) {
    }
}
