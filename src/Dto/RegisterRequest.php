<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class RegisterRequest
{
    public function __construct(
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Email(normalizer: 'trim')]
        #[Assert\Length(max: 180, normalizer: 'trim')]
        public ?string $email = null,

        #[Assert\NotBlank]
        #[Assert\Length(min: 8, max: 4096)]
        public ?string $password = null,

        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(min: 2, max: 50, normalizer: 'trim')]
        public ?string $displayName = null,
    ) {
    }
}
