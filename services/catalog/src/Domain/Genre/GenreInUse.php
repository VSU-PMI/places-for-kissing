<?php

declare(strict_types=1);

namespace App\Domain\Genre;

final class GenreInUse extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Genre is used in films and cannot be deleted');
    }
}
