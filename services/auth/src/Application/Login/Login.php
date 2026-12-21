<?php

declare(strict_types=1);

namespace App\Application\Login;

final readonly class Login
{
    public function __construct(
        public string $login,
        public string $password,
    ) {
    }
}
