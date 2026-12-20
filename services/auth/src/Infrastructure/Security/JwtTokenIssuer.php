<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Domain\User\IssuedToken;
use App\Domain\User\TokenIssuer;
use App\Domain\User\User;
use Firebase\JWT\JWT;

/**
 * Выпускает подписанный приватным ключом access-токен (RS256).
 * Клеймы: iss, sub (id пользователя), role, iat, exp. Без refresh: по истечении — повторный логин.
 */
final class JwtTokenIssuer implements TokenIssuer
{
    private readonly string $privateKey;

    public function __construct(
        string $privateKey,
        string $privateKeyFile,
        private readonly int $ttl,
        private readonly string $issuer,
    ) {
        $this->privateKey = KeyLoader::load($privateKey, $privateKeyFile);
    }

    public function issue(User $user): IssuedToken
    {
        $issuedAt = new \DateTimeImmutable();
        $expiresAt = $issuedAt->modify('+' . $this->ttl . ' seconds');

        $token = JWT::encode([
            'iss' => $this->issuer,
            'sub' => $user->id()->toRfc4122(),
            'role' => $user->role()->value,
            'iat' => $issuedAt->getTimestamp(),
            'exp' => $expiresAt->getTimestamp(),
        ], $this->privateKey, 'RS256');

        return new IssuedToken($token, $expiresAt);
    }
}
