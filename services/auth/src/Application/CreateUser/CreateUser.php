<?php

declare(strict_types=1);

namespace App\Application\CreateUser;

use App\Domain\User\Role;

final readonly class CreateUser
{
    public function __construct(
        public string $login,
        public string $password,
        public Role $role,
    ) {
    }
}
