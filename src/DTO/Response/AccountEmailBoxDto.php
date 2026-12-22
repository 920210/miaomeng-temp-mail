<?php

namespace App\DTO\Response;

use App\Entity\TemporaryEmailBox;

class AccountEmailBoxDto
{
    public function __construct(
        public string $email,
        public string $uuid,
        public \DateTimeImmutable $created_at,
        public bool $deleted,
    ) {
    }

    public static function fromEntity(TemporaryEmailBox $box): self
    {
        return new self(
            email: $box->getEmail(),
            uuid: $box->getUuid(),
            created_at: $box->getCreatedAt(),
            deleted: $box->isDeleted(),
        );
    }
}
