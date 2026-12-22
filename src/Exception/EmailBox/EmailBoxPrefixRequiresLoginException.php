<?php

namespace App\Exception\EmailBox;

use App\Exception\AbstractCustomException;
use App\Exception\ErrorCode;
use Symfony\Component\HttpFoundation\Response;

class EmailBoxPrefixRequiresLoginException extends AbstractCustomException
{
    public function getStatusCode(): int
    {
        return Response::HTTP_FORBIDDEN;
    }

    public function getErrorCode(): int
    {
        return ErrorCode::EMAIL_BOX_PREFIX_REQUIRES_LOGIN->value;
    }

    public function getErrorMessage(): string
    {
        return '登录后才可以自定义邮箱前缀。';
    }
}
