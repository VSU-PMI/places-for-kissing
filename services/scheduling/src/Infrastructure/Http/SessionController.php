<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Application\Session\SessionHandler;
use App\Domain\Session\CinemaSession;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;

#[Route('/api/v1/sessions', name: 'session_')]
final readonly class SessionController
{
    public function __construct(
        private JsonRequest $json,
        private CurrentUser $currentUser,
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(SessionHandler $handler): Response
    {
        return new ApiJsonResponse(['items' => array_map(self::serialize(...), $handler->list())]);
    }

    #[Route('/{sessionId}', name: 'get', methods: ['GET'])]
    public function get(string $sessionId, SessionHandler $handler): Response
    {
        return new ApiJsonResponse(self::serialize($handler->get($sessionId)));
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request, SessionHandler $handler): Response
    {
        $this->currentUser->requireRole($request, 'admin');
        $session = $handler->create(...$this->input($request));

        return new ApiJsonResponse(self::serialize($session), Response::HTTP_CREATED);
    }

    #[Route('/{sessionId}', name: 'update', methods: ['PUT'])]
    public function update(string $sessionId, Request $request, SessionHandler $handler): Response
    {
        $this->currentUser->requireRole($request, 'admin');

        return new ApiJsonResponse(self::serialize($handler->update($sessionId, ...$this->input($request))));
    }

    #[Route('/{sessionId}', name: 'cancel', methods: ['DELETE'])]
    public function cancel(string $sessionId, Request $request, SessionHandler $handler): Response
    {
        $this->currentUser->requireRole($request, 'admin');
        $handler->cancel($sessionId);

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    /**
     * Данные сеанса из тела запроса. Ключи совпадают с именами аргументов SessionHandler.
     *
     * @return array{filmId: string, hallId: string, startsAt: \DateTimeImmutable, price: int}
     */
    private function input(Request $request): array
    {
        $data = $this->json->decode($request, new Assert\Collection(fields: [
            'filmId' => new Assert\Required([new Assert\NotNull(), new Assert\Type('string'), new Assert\Uuid()]),
            'hallId' => new Assert\Required([new Assert\NotNull(), new Assert\Type('string'), new Assert\Uuid()]),
            'startsAt' => new Assert\Required([new Assert\NotNull(), new Assert\Type('string'), new Assert\Regex('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/')]),
            'price' => new Assert\Required([new Assert\NotNull(), new Assert\Type('integer'), new Assert\Range(min: 1, max: 100000000)]),
        ]));
        try {
            $data['startsAt'] = new \DateTimeImmutable($data['startsAt']);
        } catch (\Exception) {
            // Формат верный, а даты такой нет: 2026-13-45T18:00:00Z.
            throw new ValidationFailed('startsAt: This value is not a valid datetime.');
        }

        return $data;
    }

    /** @return array<string,mixed> */
    private static function serialize(CinemaSession $session): array
    {
        return ['id' => $session->id()->toRfc4122(), 'filmId' => $session->filmId()->toRfc4122(), 'hallId' => $session->hallId()->toRfc4122(), 'startsAt' => $session->startsAt()->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'), 'price' => $session->price()];
    }
}
