<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateReviewRequest
{
    public function __construct(
        #[Assert\NotNull]
        #[Assert\Range(min: 1, max: 10)]
        public ?int $rating = null,

        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 5000)]
        public ?string $body = null,
    ) {
    }
}
