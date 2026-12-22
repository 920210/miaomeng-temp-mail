<?php

namespace App\Exception\EmailBox;

use App\Exception\AbstractCustomException;
use App\Exception\ErrorCode;
use Symfony\Component\HttpFoundation\Response;

class EmailBoxQuotaExceededException extends AbstractCustomException
{
    public function __construct(private readonly int $quota = 10)
    {
        parent::__construct();
    }

    public function getStatusCode(): int
    {
        return Response::HTTP_CONFLICT;
    }

    public function getErrorCode(): int
    {
        return ErrorCode::EMAIL_BOX_QUOTA_EXCEEDED->value;
    }

    public function getErrorMessage(): string
    {
        return sprintf('私人邮箱额度已用完（%d/%d）。已删除的邮箱不会返还额度，如需更多额度请联系管理员。', $this->quota, $this->quota);
    }
}
