<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Application\CreateBooking\CreateBooking;
use App\Application\CreateBooking\CreateBookingHandler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Продажа в кассе: операция sellSeats из contracts/sales.yaml.
 */
final readonly class SalesController
{
    public function __construct(
        private SeatsRequest $seatsRequest,
        private CurrentUser $currentUser,
    ) {
    }

    #[Route('/api/v1/sales', name: 'sale_create', methods: ['POST'])]
    public function __invoke(Request $request, CreateBookingHandler $createBooking): Response
    {
        $cashierId = $this->currentUser->requireRole($request, 'cashier');
        [$sessionId, $seats] = $this->seatsRequest->read($request);

        return new ApiJsonResponse(
            BookingResponse::toArray($createBooking(new CreateBooking($cashierId, $sessionId, $seats, paid: true))),
            Response::HTTP_CREATED,
        );
    }
}
