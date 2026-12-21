<?php

declare(strict_types=1);

namespace App\Infrastructure\Scheduling;

use App\Domain\Session\Seat;
use App\Domain\Session\Session;
use App\Domain\Session\SessionProvider;
use Symfony\Component\Uid\Uuid;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Сеанс и схема мест из scheduling по HTTP (contracts/scheduling.yaml): GET сеанса, затем GET его зала.
 * Обе операции открыты, токен не нужен. В базу scheduling sales не ходит.
 */
final readonly class SchedulingClient implements SessionProvider
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private string $baseUrl,
    ) {
    }

    /**
     * @throws SchedulingUnavailable
     */
    public function find(Uuid $id): ?Session
    {
        $session = $this->get('/api/v1/sessions/' . $id->toRfc4122());
        if ($session === null) {
            return null;
        }
        if (!\is_string($session['startsAt'] ?? null) || !\is_int($session['price'] ?? null) || !\is_string($session['hallId'] ?? null)) {
            throw new SchedulingUnavailable('Scheduling session does not match the contract');
        }

        $hall = $this->get('/api/v1/halls/' . $session['hallId'])
            ?? throw new SchedulingUnavailable('Scheduling session refers to an unknown hall');

        try {
            $startsAt = new \DateTimeImmutable($session['startsAt']);
        } catch (\Exception $e) {
            throw new SchedulingUnavailable('Scheduling session has an invalid start time', $e);
        }

        return new Session($id, $startsAt, $session['price'], self::seats($hall['rows'] ?? null));
    }

    /**
     * Схема зала: rows[i] — число мест в ряду i + 1.
     *
     * @return list<Seat> по ряду, затем по номеру
     */
    private static function seats(mixed $rows): array
    {
        if (!\is_array($rows) || $rows === [] || !array_is_list($rows)) {
            throw new SchedulingUnavailable('Scheduling hall does not match the contract');
        }

        $seats = [];
        foreach ($rows as $index => $count) {
            if (!\is_int($count) || $count < 1) {
                throw new SchedulingUnavailable('Scheduling hall does not match the contract');
            }
            for ($number = 1; $number <= $count; ++$number) {
                $seats[] = new Seat($index + 1, $number);
            }
        }

        return $seats;
    }

    /**
     * @return array<string, mixed>|null null, если scheduling ответил 404
     */
    private function get(string $path): ?array
    {
        try {
            $response = $this->httpClient->request('GET', rtrim($this->baseUrl, '/') . $path, [
                'headers' => ['Accept' => 'application/json'],
                'timeout' => 5,
            ]);
            $status = $response->getStatusCode();
            if ($status === 404) {
                return null;
            }
            if ($status !== 200) {
                throw new SchedulingUnavailable('Scheduling returned HTTP ' . $status);
            }
            $data = $response->toArray();
        } catch (ExceptionInterface $e) {
            throw new SchedulingUnavailable('Could not read scheduling response', $e);
        }

        return $data;
    }
}
