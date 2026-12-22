<?php

namespace App\Exception\EmailBox;

use App\Exception\AbstractCustomException;
use App\Exception\ErrorCode;
use Symfony\Component\HttpFoundation\Response;

class EmailBoxAccessDeniedException extends AbstractCustomException
{
    public function getStatusCode(): int
    {
        return Response::HTTP_FORBIDDEN;
    }

    public function getErrorCode(): int
    {
        return ErrorCode::EMAIL_BOX_ACCESS_DENIED->value;
    }

    public function getErrorMessage(): string
    {
        return '这是他人的私人邮箱，登录对应账号后才能查看。';
    }
}
