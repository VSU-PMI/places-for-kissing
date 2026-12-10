<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Uid\Uuid;

/**
 * Временная замена входа: пользователь и роль берутся из заголовков X-User-Id и X-User-Role.
 * Подделать их может кто угодно, поэтому в prod заголовки не принимаются.
 */
final readonly class CurrentUser
{
    public function __construct(
        #[Autowire('%kernel.environment%')]
        private string $environment,
    ) {
    }

    /**
     * @throws Unauthorized
     */
    public function authenticate(Request $request): Actor
    {
        $id = (string) $request->headers->get('X-User-Id');
        $role = $request->headers->get('X-User-Role');

        if ($this->environment === 'prod' || !Uuid::isValid($id) || !in_array($role, ['viewer', 'cashier'], true)) {
            throw new Unauthorized();
        }

        return new Actor(Uuid::fromString($id), $role);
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
