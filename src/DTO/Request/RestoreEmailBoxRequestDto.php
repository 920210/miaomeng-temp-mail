<?php

namespace App\DTO\Request;

use Symfony\Component\Validator\Constraints as Assert;

class RestoreEmailBoxRequestDto
{
    public function __construct(
        #[Assert\NotBlank(message: '请输入邮箱地址。')]
        #[Assert\Length(max: 255)]
        public readonly string $email = '',
    ) {
    }
}
