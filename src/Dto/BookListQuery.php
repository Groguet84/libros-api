<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class BookListQuery
{
    public function __construct(
        #[Assert\Length(max: 100)]
        public ?string $q = null,

        public BookSort $sort = BookSort::Recent,

        /** With sort=rating, books with fewer votes than this go after the others. */
        #[Assert\Range(min: 1, max: 1000)]
        public int $minVotes = 1,

        #[Assert\Positive]
        public int $page = 1,

        #[Assert\Range(min: 1, max: 50)]
        public int $limit = 20,
    ) {
    }
}
