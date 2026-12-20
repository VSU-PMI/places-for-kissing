<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

/**
 * Токен отсутствует, просрочен, подписан не тем ключом или имеет чужой issuer/роль.
 */
final class InvalidToken extends \RuntimeException
{
}
