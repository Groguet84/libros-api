<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * A partial update: a missing field keeps its value.
 */
final class UpdateReviewRequest
{
    public function __construct(
        #[Assert\Range(min: 1, max: 10)]
        public ?int $rating = null,

        #[Assert\NotBlank(allowNull: true, normalizer: 'trim')]
        #[Assert\Length(max: 5000)]
        public ?string $body = null,
    ) {
    }

    #[Assert\Callback]
    public function validateNotEmpty(ExecutionContextInterface $context): void
    {
        if (null === $this->rating && null === $this->body) {
            $context->buildViolation('Give a rating, a body or both.')->addViolation();
        }
    }
}
