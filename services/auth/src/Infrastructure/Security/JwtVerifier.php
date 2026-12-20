<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Domain\User\Role;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Symfony\Component\Uid\Uuid;

/**
 * Проверяет подпись access-токена публичным ключом (RS256), срок действия и issuer,
 * и достаёт из него пользователя и роль. В базу auth не ходит.
 */
final class JwtVerifier
{
    private readonly string $publicKey;

    public function __construct(
        string $publicKey,
        string $publicKeyFile,
        private readonly string $issuer,
    ) {
        $this->publicKey = KeyLoader::load($publicKey, $publicKeyFile);
    }

    /**
     * @throws InvalidToken если токен нельзя доверять
     */
    public function verify(string $token): VerifiedToken
    {
        try {
            $payload = JWT::decode($token, new Key($this->publicKey, 'RS256'));
        } catch (\Throwable $error) {
            // Просрочен, подпись не сходится, ключ не настроен, тело битое — всё это недоверенный токен.
            throw new InvalidToken($error->getMessage(), 0, $error);
        }

        if (($payload->iss ?? null) !== $this->issuer) {
            throw new InvalidToken('Unexpected token issuer');
        }

        $sub = (string) ($payload->sub ?? '');
        $role = Role::tryFrom((string) ($payload->role ?? ''));
        if (!Uuid::isValid($sub) || $role === null) {
            throw new InvalidToken('Token is missing subject or role');
        }

        return new VerifiedToken(Uuid::fromString($sub), $role);
    }
}
