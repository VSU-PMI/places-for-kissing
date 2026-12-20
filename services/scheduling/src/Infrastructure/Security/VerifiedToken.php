<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use Symfony\Component\Uid\Uuid;

/**
 * Проверенные данные из access-токена: кто (sub) и с какой ролью.
 * Роль — строка из клейма токена; scheduling различает только admin, остальные роли читают расписание без токена.
 */
final readonly class VerifiedToken
{
    public function __construct(
        public Uuid $userId,
        public string $role,
    ) {
    }
}
