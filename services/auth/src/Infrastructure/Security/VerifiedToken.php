<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Domain\User\Role;
use Symfony\Component\Uid\Uuid;

/**
 * Проверенные данные из access-токена: кто (sub) и с какой ролью.
 */
final readonly class VerifiedToken
{
    public function __construct(
        public Uuid $userId,
        public Role $role,
    ) {
    }
}
