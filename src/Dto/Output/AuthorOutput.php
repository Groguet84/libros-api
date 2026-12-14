<?php

namespace App\Dto\Output;

use App\Entity\User;

/**
 * The public data of the author of a review. The email is private.
 */
final readonly class AuthorOutput
{
    public function __construct(
        public int $id,
        public string $displayName,
    ) {
    }

    public static function fromEntity(User $user): self
    {
        return new self($user->getId(), $user->getDisplayName());
    }
}
