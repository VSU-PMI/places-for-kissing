<?php

declare(strict_types=1);

namespace App\Domain\Person;

final class PersonNotFound extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Person not found');
    }
}
