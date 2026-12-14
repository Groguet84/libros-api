<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class ImportBookRequest
{
    public function __construct(
        /** Open Library work id, such as "OL27513W". */
        #[Assert\Regex('/^OL\d+W$/', message: 'This value is not an Open Library work id, such as "OL27513W".')]
        public ?string $workKey = null,

        #[Assert\Isbn]
        public ?string $isbn = null,
    ) {
    }

    #[Assert\Callback]
    public function validateOneReference(ExecutionContextInterface $context): void
    {
        if ((null === $this->workKey) === (null === $this->isbn)) {
            $context->buildViolation('Give either a workKey or an isbn.')->addViolation();
        }
    }
}
