<?php

declare(strict_types=1);

namespace App\Domain\User;

/**
 * Хеширование пароля. Реализация живёт в Infrastructure: Domain не знает алгоритма.
 */
interface PasswordHasher
{
    public function hash(string $plainPassword): string;

    public function verify(string $hash, string $plainPassword): bool;
}
