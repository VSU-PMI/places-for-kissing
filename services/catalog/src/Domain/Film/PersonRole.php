<?php

declare(strict_types=1);

namespace App\Domain\Film;

/**
 * Роль человека в конкретном фильме. Один человек может быть режиссёром одного фильма и актёром другого,
 * а то и обоими в одном фильме, поэтому роль хранится в участии (FilmPerson), а не в справочнике людей.
 */
enum PersonRole: string
{
    case Director = 'director';
    case Actor = 'actor';
}
