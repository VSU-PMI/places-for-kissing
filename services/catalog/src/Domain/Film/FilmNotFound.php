<?php

declare(strict_types=1);

namespace App\Domain\Film;

final class FilmNotFound extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Film not found');
    }
}
