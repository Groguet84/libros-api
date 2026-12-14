<?php

namespace App\Dto\Output;

use App\Entity\User;

final readonly class UserOutput
{
    public function __construct(
        public int $id,
        public string $email,
        public string $displayName,
        public \DateTimeImmutable $createdAt,
    ) {
    }

    public static function fromEntity(User $user): self
    {
        return new self($user->getId(), $user->getEmail(), $user->getDisplayName(), $user->getCreatedAt());
    }
}
