<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Infrastructure\Security\InvalidToken;
use App\Infrastructure\Security\JwtVerifier;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Uid\Uuid;

/**
 * Достаёт пользователя из access-токена в заголовке Authorization: Bearer <jwt>.
 * Токены выпускает сервис auth, sales проверяет их публичным ключом (RS256); в базу auth не ходит.
 */
final readonly class CurrentUser
{
    public function __construct(
        private JwtVerifier $verifier,
        private Connection $connection,
    ) {
    }

    /**
     * @throws Unauthorized если токена нет или он недоверенный
     */
    public function authenticate(Request $request): Actor
    {
        $header = (string) $request->headers->get('Authorization');
        if (!str_starts_with($header, 'Bearer ')) {
            throw new Unauthorized();
        }

        try {
            $verified = $this->verifier->verify(substr($header, 7));
        } catch (InvalidToken) {
            throw new Unauthorized();
        }

        // Триггеры аудита берут автора изменений из этой настройки соединения.
        $this->connection->executeQuery("SELECT set_config('audit.actor', ?, false)", [(string) $verified->userId]);

        return new Actor($verified->userId, $verified->role);
    }

    /**
     * @throws Unauthorized
     * @throws Forbidden    если роль другая
     */
    public function requireRole(Request $request, string $role): Uuid
    {
        $actor = $this->authenticate($request);
        if ($actor->role !== $role) {
            throw new Forbidden();
        }

        return $actor->id;
    }
}
