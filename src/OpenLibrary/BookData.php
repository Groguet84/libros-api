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
        /** The ISBN of an edition in Spanish, to find a synopsis in Spanish. It can be another edition than $isbn13. */
        public ?string $spanishEditionIsbn = null,
    ) {
    }
}
