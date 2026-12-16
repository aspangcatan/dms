<?php

namespace App\DataTransferObjects\Auth;

final class LoginData
{
    public function __construct(
        public readonly string $username,
        public readonly string $password,
        public readonly ?string $ip,
    ) {
    }
}
