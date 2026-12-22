<?php

namespace App\Exception\EmailBox;

use App\Exception\AbstractCustomException;
use App\Exception\ErrorCode;
use Symfony\Component\HttpFoundation\Response;

class EmailBoxNotFoundException extends AbstractCustomException
{
    public function getStatusCode(): int
    {
        return Response::HTTP_NOT_FOUND;
    }

    public function getErrorCode(): int
    {
        return ErrorCode::EMAIL_BOX_NOT_FOUND->value;
    }

    public function getErrorMessage(): string
    {
        return '没有找到这个邮箱地址，请检查是否输入有误。';
    }
}
