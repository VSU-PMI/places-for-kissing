<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Application\CreateBooking\CreateBooking;
use App\Application\CreateBooking\CreateBookingHandler;
use App\Domain\Booking\Booking;
use App\Domain\Booking\Ticket;
use App\Domain\Session\Seat;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Брони: пока только операция createBooking из contracts/sales.yaml.
 */
#[Route('/api/v1/bookings', name: 'booking_')]
final readonly class BookingController
{
    private const int MAX_SEATS = 10;

    public function __construct(
        private JsonRequest $jsonRequest,
        private CurrentUser $currentUser,
    ) {
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request, CreateBookingHandler $createBooking): Response
    {
        $userId = $this->currentUser->requireRole($request, 'viewer');

        $body = $this->jsonRequest->decode($request, new Assert\Collection(fields: [
            'sessionId' => new Assert\Sequentially([new Assert\Type('string'), new Assert\NotBlank(), new Assert\Uuid(strict: false)]),
            'seats' => new Assert\Sequentially([
                new Assert\Type('array'),
                new Assert\Count(min: 1, max: self::MAX_SEATS),
                new Assert\All([new Assert\Type(\stdClass::class)]),
            ]),
        ]));

        $booking = $createBooking(new CreateBooking(
            $userId,
            Uuid::fromString($body['sessionId']),
            $this->readSeats($body['seats']),
        ));

        return new ApiJsonResponse(self::toArray($booking), Response::HTTP_CREATED);
    }

    /**
     * @param list<\stdClass> $items
     *
     * @return list<Seat>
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

    /**
     * Бронь по схеме Booking.
     *
     * @return array<string, mixed>
     */
    private static function toArray(Booking $booking): array
    {
        return [
            'id' => $booking->id()->toRfc4122(),
            'code' => $booking->code(),
            'sessionId' => $booking->sessionId()->toRfc4122(),
            'status' => $booking->status()->value,
            'expiresAt' => $booking->expiresAt()?->format('Y-m-d\TH:i:s\Z'),
            'totalPrice' => $booking->totalPrice(),
            'tickets' => array_map(static fn (Ticket $ticket): array => [
                'id' => $ticket->id()->toRfc4122(),
                'row' => $ticket->row(),
                'number' => $ticket->number(),
                'price' => $ticket->price(),
            ], $booking->tickets()),
            'createdAt' => $booking->createdAt()->format('Y-m-d\TH:i:s\Z'),
        ];
    }
}
