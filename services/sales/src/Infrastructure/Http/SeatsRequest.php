<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Domain\Session\Seat;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Тело SeatsRequest из contracts/sales.yaml: сеанс и от одного до десяти разных мест.
 */
final readonly class SeatsRequest
{
    private const int MAX_SEATS = 10;

    public function __construct(
        private JsonRequest $jsonRequest,
    ) {
    }

    /**
     * @return array{Uuid, non-empty-list<Seat>}
     *
     * @throws MalformedRequest
     * @throws ValidationFailed
     */
    public function read(Request $request): array
    {
        $body = $this->jsonRequest->decode($request, new Assert\Collection(fields: [
            'sessionId' => new Assert\Sequentially([new Assert\Type('string'), new Assert\NotBlank(), new Assert\Uuid(strict: false)]),
            'seats' => new Assert\Sequentially([
                new Assert\Type('array'),
                new Assert\Count(min: 1, max: self::MAX_SEATS),
                new Assert\All([new Assert\Type(\stdClass::class)]),
            ]),
        ]));

        return [Uuid::fromString($body['sessionId']), $this->readSeats($body['seats'])];
    }

    /**
     * @param list<\stdClass> $items
     *
     * @return non-empty-list<Seat>
     */
    private function readSeats(array $items): array
    {
        $positive = new Assert\Sequentially([new Assert\NotNull(), new Assert\Type('int'), new Assert\Positive()]);

        $seats = [];
        foreach ($items as $item) {
            $data = get_object_vars($item);
            $this->jsonRequest->validate($data, new Assert\Collection(fields: ['row' => $positive, 'number' => $positive]));

            $seat = new Seat($data['row'], $data['number']);
            if (isset($seats[$seat->key()])) {
                throw new ValidationFailed('seats: Seats must be unique.');
            }
            $seats[$seat->key()] = $seat;
        }

        return array_values($seats);
    }
}
