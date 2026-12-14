<?php

namespace App\OpenLibrary;

final readonly class BookData
{
    public function __construct(
        public string $workKey,
        public string $title,
        public ?string $author,
        public ?string $isbn13,
        public ?string $coverUrl,
        public ?string $publisher,
        public ?int $publishedYear,
        public ?int $pageCount,
        public ?string $synopsis,
    ) {
    }
}
