<?php

declare(strict_types=1);

namespace App\Domain\Genre;

final class GenreNotFound extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Genre not found');
    }
}
