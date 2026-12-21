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
use App\Domain\Session\SessionAlreadyStarted;
use App\Domain\Session\SessionBookings;
use App\Domain\Session\SessionHasBookings;
use App\Domain\Session\SessionNotFound;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final readonly class SessionHandler
{
    public function __construct(
        private EntityManagerInterface $em,
        private FilmProvider $catalog,
        private SessionBookings $bookings,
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
        $session = Uuid::isValid($id) ? $this->em->find(CinemaSession::class, Uuid::fromString($id)) : null;

        return $session ?? throw new SessionNotFound('Session not found');
    }

    public function create(string $filmId, string $hallId, \DateTimeImmutable $startsAt, int $price): CinemaSession
    {
        $endsAt = $this->plannedEnd($filmId, $startsAt, $price);

        return $this->em->wrapInTransaction(function () use ($filmId, $hallId, $startsAt, $endsAt, $price): CinemaSession {
            $hall = $this->lockFreeHall($hallId, $startsAt, $endsAt);
            $session = new CinemaSession(Uuid::v7(), Uuid::fromString($filmId), $hall, $startsAt, $endsAt, $price);
            $this->em->persist($session);

            return $session;
        });
    }

    /**
     * Заменяет все данные сеанса. Новые данные проходят те же проверки, что и при создании.
     */
    public function update(string $id, string $filmId, string $hallId, \DateTimeImmutable $startsAt, int $price): CinemaSession
    {
        $session = $this->getChangeable($id);
        $endsAt = $this->plannedEnd($filmId, $startsAt, $price);

        return $this->em->wrapInTransaction(function () use ($session, $filmId, $hallId, $startsAt, $endsAt, $price): CinemaSession {
            $hall = $this->lockFreeHall($hallId, $startsAt, $endsAt, $session->id());
            $session->change(Uuid::fromString($filmId), $hall, $startsAt, $endsAt, $price);

            return $session;
        });
    }

    /**
     * Удаляет сеанс из расписания. Что было в сеансе и кто его отменил, остаётся в журнале аудита.
     */
    public function cancel(string $id): void
    {
        $this->em->remove($this->getChangeable($id));
        $this->em->flush();
    }

    /**
     * Менять и отменять можно только будущий сеанс, на который нет броней и билетов: их владельцы
     * иначе остались бы без сеанса, который выбрали, а возврата билетов в системе нет.
     */
    private function getChangeable(string $id): CinemaSession
    {
        $session = $this->get($id);
        if ($session->hasStarted(new \DateTimeImmutable())) {
            throw new SessionAlreadyStarted('Session has already started');
        }
        if ($this->bookings->existFor($session->id())) {
            throw new SessionHasBookings('Session has active bookings or sold tickets');
        }

        return $session;
    }

    /**
     * Проверяет фильм, время и цену, возвращает конец сеанса вместе с уборкой.
     */
    private function plannedEnd(string $filmId, \DateTimeImmutable $startsAt, int $price): \DateTimeImmutable
    {
        if ($startsAt <= new \DateTimeImmutable()) {
            throw new InvalidSession('Session cannot start in the past');
        }
        if ($price < 1) {
            throw new InvalidSession('Price must be positive');
        }
        $film = $this->catalog->getFilm($filmId);
        if ($film['status'] !== 'in_rotation') {
            throw new InvalidSession('Cannot schedule a session for a film that is not in rotation');
        }

        return $startsAt->modify(sprintf('+%d minutes', $film['durationMinutes'] + $this->cleaningMinutes));
    }

    /**
     * Блокирует строку зала до конца транзакции и проверяет, что зал свободен. Блокировка выстраивает
     * в очередь изменения расписания зала и вывод зала из эксплуатации.
     *
     * @param Uuid|null $except сеанс, который переносят: с самим собой он не пересекается
     */
    private function lockFreeHall(string $hallId, \DateTimeImmutable $startsAt, \DateTimeImmutable $endsAt, ?Uuid $except = null): Hall
    {
        $hall = $this->em->find(Hall::class, Uuid::fromString($hallId), LockMode::PESSIMISTIC_WRITE);
        if ($hall === null || $hall->status() !== HallStatus::Active) {
            throw new HallNotFound('Active hall not found');
        }

        $overlap = $this->em->getConnection()->fetchOne(
            <<<'SQL'
                SELECT 1 FROM cinema_session
                WHERE hall_id = :hall AND id IS DISTINCT FROM :except
                  AND tstzrange(starts_at, ends_at, '[)') && tstzrange(:start, :end, '[)')
                LIMIT 1
                SQL,
            [
                'hall' => $hallId,
                'except' => $except?->toRfc4122(),
                'start' => $startsAt->format(\DATE_ATOM),
                'end' => $endsAt->format(\DATE_ATOM),
            ],
        );
        if ($overlap !== false) {
            throw new SessionAlreadyOverlaps('The hall already has a session at this time (cleaning time included)');
        }

        return $hall;
    }
}
