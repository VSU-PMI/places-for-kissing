<?php

declare(strict_types=1);

namespace App\Domain\Person;

final class PersonInUse extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Person is used in films and cannot be deleted');
    }
}
