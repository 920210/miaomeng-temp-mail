<?php

namespace App\DTO\Response;

use App\Entity\ReceivedEmail;
use App\Service\VerificationCodeExtractor;

class ReceivedEmailResponseListDto
{
    public function __construct(
        public string $uuid,
        public string $from,
        public string $real_to,
        public ?string $from_name,
        public string $subject,
        public ?string $verification_code,
        public \DateTimeImmutable $received_at,
    ) {
    }

    public static function fromEntity(ReceivedEmail $email): self
    {
        return new self(
            uuid: $email->getUuid(),
            from: $email->getFromAddress() ?? $email->getRealFrom(),
            real_to: $email->getRealTo(),
            from_name: $email->getFromName(),
            subject: $email->getSubject() ?? '(无主题)',
            verification_code: VerificationCodeExtractor::extract($email->getSubject(), $email->getHtml()),
            received_at: $email->getCreatedAt() ?? new \DateTimeImmutable(),
        );
    }
}
