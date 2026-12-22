<?php

namespace App\Exception\EmailBox;

use App\Exception\AbstractCustomException;
use App\Exception\ErrorCode;
use Symfony\Component\HttpFoundation\Response;

class EmailBoxPrefixTakenException extends AbstractCustomException
{
    public function getStatusCode(): int
    {
        return Response::HTTP_CONFLICT;
    }

    public function getErrorCode(): int
    {
        return ErrorCode::EMAIL_BOX_PREFIX_TAKEN->value;
    }

    public function getErrorMessage(): string
    {
        return '这个前缀已经被占用了，换一个试试。';
    }
}
