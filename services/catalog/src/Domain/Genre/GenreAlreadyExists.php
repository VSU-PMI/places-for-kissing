<?php

declare(strict_types=1);

namespace App\Domain\Genre;

final class GenreAlreadyExists extends \DomainException
{
    public function __construct(string $name)
    {
        parent::__construct(sprintf('Genre "%s" already exists', $name));
    }
}
