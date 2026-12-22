<?php

namespace App\DTO\Request;

use Symfony\Component\Validator\Constraints as Assert;

class CreateEmailBoxRequestDto
{
    public function __construct(
        #[Assert\Length(max: 255)]
        public readonly ?string $domain = null,

        #[Assert\Length(min: 2, max: 30, minMessage: '前缀长度需为 2-30 个字符。', maxMessage: '前缀长度需为 2-30 个字符。')]
        #[Assert\Regex(pattern: '/^[a-z0-9][a-z0-9._-]*$/', message: '前缀只能包含小写字母、数字、点、下划线和短横线，且以字母或数字开头。')]
        public readonly ?string $prefix = null,
    ) {
    }
}
