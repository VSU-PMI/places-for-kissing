<?php

declare(strict_types=1);

namespace App\Application\Login;

use App\Domain\User\IssuedToken;
use App\Domain\User\User;

final readonly class LoginResult
{
    public function __construct(
        public User $user,
        public IssuedToken $token,
    ) {
    }
}
