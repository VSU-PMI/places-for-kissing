<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Domain\User\PasswordHasher;
use Symfony\Component\PasswordHasher\Hasher\NativePasswordHasher;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;

/**
 * Хеширование пароля стандартным автоподбираемым алгоритмом PHP (bcrypt/argon).
 */
final class SymfonyPasswordHasher implements PasswordHasher
{
    private readonly PasswordHasherInterface $hasher;

    public function __construct()
    {
        $this->hasher = new NativePasswordHasher();
    }

    public function hash(string $plainPassword): string
    {
        return $this->hasher->hash($plainPassword);
    }

    public function verify(string $hash, string $plainPassword): bool
    {
        return $this->hasher->verify($hash, $plainPassword);
    }
}
