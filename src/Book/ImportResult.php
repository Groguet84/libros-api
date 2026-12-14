<?php

namespace App\Book;

use App\Entity\Book;

final readonly class ImportResult
{
    public function __construct(
        public Book $book,
        public bool $created,
    ) {
    }
}
