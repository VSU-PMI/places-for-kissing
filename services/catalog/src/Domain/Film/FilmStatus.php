<?php

declare(strict_types=1);

namespace App\Domain\Film;

/**
 * Статус проката. Фильм не удаляется: его снимают с проката, и новые сеансы на него не назначаются.
 */
enum FilmStatus: string
{
    case InRotation = 'in_rotation';
    case Withdrawn = 'withdrawn';
}
