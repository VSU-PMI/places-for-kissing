<?php

declare(strict_types=1);

namespace App\Domain\User;

/**
 * Выпущенный access-токен и момент его истечения.
 */
final readonly class IssuedToken
{
    public function __construct(
        public string $token,
        public \DateTimeImmutable $expiresAt,
    ) {
    }
}
