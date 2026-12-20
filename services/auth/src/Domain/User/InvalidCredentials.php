<?php

declare(strict_types=1);

namespace App\Domain\User;

final class InvalidCredentials extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Invalid login or password');
    }
}
