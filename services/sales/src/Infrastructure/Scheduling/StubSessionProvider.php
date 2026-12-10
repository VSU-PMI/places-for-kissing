<?php

declare(strict_types=1);

namespace App\Infrastructure\Scheduling;

use App\Domain\Session\Seat;
use App\Domain\Session\Session;
use App\Domain\Session\SessionProvider;
use Symfony\Component\Uid\Uuid;

/**
 * Временная замена scheduling: два выдуманных сеанса в зале из трёх рядов (8, 10 и 12 мест).
 * Когда у scheduling появится API, вместо неё нужна реализация SessionProvider с HTTP-запросами.
 */
final class StubSessionProvider implements SessionProvider
{
    /** Всегда начинается завтра. */
    public const string UPCOMING_SESSION_ID = '01900000-0000-7000-8000-000000000001';
    /** Всегда начался вчера. */
    public const string STARTED_SESSION_ID = '01900000-0000-7000-8000-000000000002';

    private const array SEATS_IN_ROW = [1 => 8, 2 => 10, 3 => 12];
    private const int PRICE = 45000;

    public function find(Uuid $id): ?Session
    {
        $day = match ($id->toRfc4122()) {
            self::UPCOMING_SESSION_ID => 'tomorrow 18:00',
            self::STARTED_SESSION_ID => 'yesterday 18:00',
            default => null,
        };
        if ($day === null) {
            return null;
        }

        $seats = [];
        foreach (self::SEATS_IN_ROW as $row => $count) {
            for ($number = 1; $number <= $count; ++$number) {
                $seats[] = new Seat($row, $number);
            }
        }

        return new Session($id, new \DateTimeImmutable($day, new \DateTimeZone('UTC')), self::PRICE, $seats);
    }
}
