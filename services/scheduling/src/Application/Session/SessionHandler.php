<?php

declare(strict_types=1);

namespace App\Application\Session;

use App\Domain\Film\FilmProvider;
use App\Domain\Hall\Hall;
use App\Domain\Hall\HallNotFound;
use App\Domain\Hall\HallStatus;
use App\Domain\Session\CinemaSession;
use App\Domain\Session\InvalidSession;
use App\Domain\Session\SessionAlreadyOverlaps;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final readonly class SessionHandler
{
    public function __construct(
        private EntityManagerInterface $em,
        private FilmProvider $catalog,
        private int $cleaningMinutes = 15,
    ) {
    }

    /** @return list<CinemaSession> */
    public function list(): array
    {
        return $this->em->getRepository(CinemaSession::class)->findBy([], ['startsAt' => 'ASC']);
    }

    public function get(string $id): CinemaSession
    {
        return $this->em->find(CinemaSession::class, Uuid::fromString($id)) ?? throw new \App\Domain\Session\SessionNotFound('Session not found');
    }

    public function create(string $filmId, string $hallId, \DateTimeImmutable $startsAt, int $price): CinemaSession
    {
        if ($startsAt <= new \DateTimeImmutable('now', new \DateTimeZone('UTC'))) {
            throw new InvalidSession('Session cannot start in the past');
        }
        if ($price < 1) {
            throw new InvalidSession('Price must be positive');
        }
        $hall = $this->em->find(Hall::class, Uuid::fromString($hallId));
        if (!$hall || $hall->status() !== HallStatus::Active) {
            throw new HallNotFound('Active hall not found');
        }
        $film = $this->catalog->getFilm($filmId);
        if ($film['status'] !== 'in_rotation') {
            throw new InvalidSession('Cannot schedule a session for a film that is not in rotation');
        }
        $endsAt = $startsAt->modify('+' . $film['durationMinutes'] . ' minutes')->modify('+' . $this->cleaningMinutes . ' minutes');
        $session = new CinemaSession(Uuid::v7(), Uuid::fromString($filmId), Uuid::fromString($hallId), $startsAt, $endsAt, $price);
        $connection = $this->em->getConnection();
        $connection->beginTransaction();
        try {
            // Блокировка строки зала сериализует создание сеансов и вывод зала из эксплуатации.
            $hallStatus = $connection->fetchOne('SELECT status FROM hall WHERE id = :hall FOR UPDATE', ['hall' => $hallId]);
            if ($hallStatus !== HallStatus::Active->value) {
                throw new HallNotFound('Active hall not found');
            }
            $overlap = $connection->fetchOne(
                "SELECT 1 FROM cinema_session WHERE hall_id = :hall AND tstzrange(starts_at, ends_at, '[)') && tstzrange(:start, :end, '[)') LIMIT 1",
                ['hall' => $hallId, 'start' => $startsAt->format('Y-m-d H:i:sP'), 'end' => $endsAt->format('Y-m-d H:i:sP')]
            );
            if ($overlap) {
                throw new SessionAlreadyOverlaps('The hall already has a session at this time (cleaning time included)');
            }
            $this->em->persist($session);
            $this->em->flush();
            $connection->commit();
        } catch (\Throwable $e) {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
            if ($e instanceof SessionAlreadyOverlaps) {
                throw $e;
            }
            if ($e instanceof UniqueConstraintViolationException) {
                throw new SessionAlreadyOverlaps('The hall already has a session at this time');
            }
            throw $e;
        }

        return $session;
    }
}
