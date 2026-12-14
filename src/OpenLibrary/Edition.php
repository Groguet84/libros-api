<?php

namespace App\OpenLibrary;

/**
 * One edition of a work, as returned by the ISBN endpoint.
 */
final readonly class Edition
{
    public function __construct(
        public string $workKey,
        public string $isbn13,
        public ?string $publisher,
        public ?int $publishedYear,
        public ?int $pageCount,
        public ?string $coverUrl,
    ) {
    }
}
