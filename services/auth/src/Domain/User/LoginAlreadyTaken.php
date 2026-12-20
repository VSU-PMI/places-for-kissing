<?php

declare(strict_types=1);

namespace App\Domain\User;

final class LoginAlreadyTaken extends \DomainException
{
    public function __construct(string $login)
    {
        parent::__construct('Login already taken: ' . $login);
    }
}
