<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Application\Hall\HallHandler;
use App\Domain\Hall\Hall;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;

#[Route('/api/v1/halls', name: 'hall_')]
final readonly class HallController
{
    public function __construct(
        private JsonRequest $json,
        private CurrentUser $currentUser,
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(HallHandler $handler): Response
    {
        return new ApiJsonResponse(['items' => array_map(self::serialize(...), $handler->list())]);
    }

    #[Route('/{hallId}', name: 'get', methods: ['GET'])]
    public function get(string $hallId, HallHandler $handler): Response
    {
        return new ApiJsonResponse(self::serialize($handler->get($hallId)));
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request, HallHandler $handler): Response
    {
        $this->currentUser->requireRole($request, 'admin');
        $data = $this->json->decode($request, new Assert\Collection(fields: [
            'name' => new Assert\Required([new Assert\Type('string'), new Assert\NotBlank(normalizer: 'trim'), new Assert\Length(max: 100)]),
            'rows' => new Assert\Required([new Assert\Type('array'), new Assert\Count(min: 1, max: 30), new Assert\All([new Assert\Type('integer'), new Assert\Range(min: 1, max: 50)])]),
        ]));
        $hall = $handler->create(trim($data['name']), array_values($data['rows']));

        return new ApiJsonResponse(self::serialize($hall), Response::HTTP_CREATED);
    }

    #[Route('/{hallId}/status', name: 'status', methods: ['PUT'])]
    public function retire(string $hallId, Request $request, HallHandler $handler): Response
    {
        $this->currentUser->requireRole($request, 'admin');
        $this->json->decode($request, new Assert\Collection(fields: ['status' => new Assert\Required(new Assert\IdenticalTo('retired'))]));

        return new ApiJsonResponse(self::serialize($handler->retire($hallId)));
    }

    /** @return array<string,mixed> */
    private static function serialize(Hall $hall): array
    {
        return ['id' => $hall->id()->toRfc4122(), 'name' => $hall->name(), 'status' => $hall->status()->value, 'rows' => $hall->rows()];
    }
}
