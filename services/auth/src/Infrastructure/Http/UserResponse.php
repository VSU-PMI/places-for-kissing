<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Domain\User\User;

/**
 * Пользователь по схеме User из контракта. Хеш пароля наружу не отдаётся.
 */
final class UserResponse
{
    /**
     * @return array{id: string, login: string, role: string}
     */
    public static function toArray(User $user): array
    {
        return [
            'id' => $user->id()->toRfc4122(),
            'login' => $user->login(),
            'role' => $user->role()->value,
        ];
    }
}
