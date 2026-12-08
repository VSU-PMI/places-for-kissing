<?php

declare(strict_types=1);

namespace App\Domain\Film;

/**
 * Возрастное ограничение фильма. Значения — как в контракте и в базе.
 */
enum AgeRating: string
{
    case ZeroPlus = '0+';
    case SixPlus = '6+';
    case TwelvePlus = '12+';
    case SixteenPlus = '16+';
    case EighteenPlus = '18+';
}
