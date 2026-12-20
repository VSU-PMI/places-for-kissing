<?php

declare(strict_types=1);

namespace App\Domain\User;

/**
 * Выпуск access-токена для пользователя. Реализация (JWT) живёт в Infrastructure.
 */
interface TokenIssuer
{
    public function issue(User $user): IssuedToken;
}
