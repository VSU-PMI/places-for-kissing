<?php

declare(strict_types=1);

namespace App\Domain\Genre;

final class GenreAlreadyExists extends \DomainException
{
    public function __construct(string $name)
    {
        parent::__construct('Genre already exists: ' . $name);
    }
}
