<?php

namespace App\Exception\RateLimit;

use App\Exception\AbstractCustomException;
use App\Exception\ErrorCode;
use Symfony\Component\HttpFoundation\Response;

class RateLimitExceededException extends AbstractCustomException
{
    public function __construct(private readonly int $retryAfterSeconds)
    {
        parent::__construct();
    }

    public function getStatusCode(): int
    {
        return Response::HTTP_TOO_MANY_REQUESTS;
    }

    public function getErrorCode(): int
    {
        return ErrorCode::RATE_LIMIT_EXCEEDED->value;
    }

    public function getErrorMessage(): string
    {
        return sprintf('操作过于频繁，请 %d 秒后再试。', max(1, $this->retryAfterSeconds));
    }

    public function getHeaders(): array
    {
        return ['Retry-After' => (string) max(1, $this->retryAfterSeconds)];
    }
}