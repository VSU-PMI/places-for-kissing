<?php

declare(strict_types=1);

namespace App\Domain\Session;

final class SessionAlreadyStarted extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Session has already started');
    }
}
