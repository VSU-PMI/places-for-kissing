<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Application\CancelBooking\CancelBooking;
use App\Application\CancelBooking\CancelBookingHandler;
use App\Application\CreateBooking\CreateBooking;
use App\Application\CreateBooking\CreateBookingHandler;
use App\Application\FindBookingByCode\FindBookingByCodeHandler;
use App\Application\GetBooking\GetBooking;
use App\Application\GetBooking\GetBookingHandler;
use App\Application\PayBooking\PayBooking;
use App\Application\PayBooking\PayBookingHandler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Брони: операции createBooking, findBookings, getBooking, cancelBooking, payBooking из contracts/sales.yaml.
 */
#[Route('/api/v1/bookings', name: 'booking_')]
final readonly class BookingController
{
    public function __construct(
        private JsonRequest $jsonRequest,
        private SeatsRequest $seatsRequest,
        private CurrentUser $currentUser,
    ) {
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request, CreateBookingHandler $createBooking): Response
    {
        $userId = $this->currentUser->requireRole($request, 'viewer');
        [$sessionId, $seats] = $this->seatsRequest->read($request);

        return new ApiJsonResponse(
            BookingResponse::toArray($createBooking(new CreateBooking($userId, $sessionId, $seats))),
            Response::HTTP_CREATED,
        );
    }

    #[Route('', name: 'find', methods: ['GET'])]
    public function find(Request $request, FindBookingByCodeHandler $findByCode): Response
    {
        $this->currentUser->requireRole($request, 'cashier');
        $this->jsonRequest->validate(['code' => $request->query->get('code')], new Assert\Collection(fields: [
            'code' => new Assert\Sequentially([new Assert\Type('string'), new Assert\NotBlank(normalizer: 'trim')]),
        ]));

        $booking = $findByCode((string) $request->query->get('code'));

        return new ApiJsonResponse(['items' => $booking === null ? [] : [BookingResponse::toArray($booking)]]);
    }

    #[Route('/{bookingId}', name: 'get', methods: ['GET'])]
    public function get(string $bookingId, Request $request, GetBookingHandler $getBooking): Response
    {
        $actor = $this->currentUser->authenticate($request);

        return new ApiJsonResponse(BookingResponse::toArray($getBooking(new GetBooking($bookingId, $actor->ownerFilter()))));
    }

    #[Route('/{bookingId}', name: 'cancel', methods: ['DELETE'])]
    public function cancel(string $bookingId, Request $request, CancelBookingHandler $cancelBooking): Response
    {
        $actor = $this->currentUser->authenticate($request);
        $cancelBooking(new CancelBooking($bookingId, $actor->ownerFilter()));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    #[Route('/{bookingId}/payment', name: 'pay', methods: ['POST'])]
    public function pay(string $bookingId, Request $request, PayBookingHandler $payBooking): Response
    {
        $actor = $this->currentUser->authenticate($request);

        return new ApiJsonResponse(BookingResponse::toArray($payBooking(new PayBooking($bookingId, $actor->ownerFilter()))));
    }
}
