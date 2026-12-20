<?php
declare(strict_types=1);
namespace App\Application\Session;
use App\Domain\Hall\Hall;
use App\Domain\Hall\HallStatus;
use App\Domain\Hall\HallNotFound;
use App\Domain\Session\CinemaSession;
use App\Domain\Session\InvalidSession;
use App\Domain\Session\SessionAlreadyOverlaps;
use App\Domain\Film\FilmProvider;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final readonly class SessionHandler
{
    public function __construct(
    private EntityManagerInterface $em,
    private FilmProvider $catalog,
    private int $cleaningMinutes = 15,
) {}
    /** @return list<CinemaSession> */
    public function list(): array { return $this->em->getRepository(CinemaSession::class)->findBy([],['startsAt'=>'ASC']); }
    public function get(string $id): CinemaSession
    { return $this->em->find(CinemaSession::class,Uuid::fromString($id)) ?? throw new \App\Domain\Session\SessionNotFound('Сеанс не найден'); }
    public function create(string $filmId,string $hallId,\DateTimeImmutable $startsAt,int $price): CinemaSession
    {
        if ($startsAt <= new \DateTimeImmutable('now',new \DateTimeZone('UTC'))) throw new InvalidSession('Сеанс не может начинаться в прошлом');
        if ($price<1) throw new InvalidSession('Цена должна быть положительной');
        $hall=$this->em->find(Hall::class,Uuid::fromString($hallId));
        if (!$hall || $hall->status()!==HallStatus::Active) throw new \App\Domain\Hall\HallNotFound('Активный зал не найден');
        $film=$this->catalog->getFilm($filmId);
        if ($film['status']!=='in_rotation') throw new InvalidSession('Нельзя назначить сеанс фильму, снятому с проката');
        $endsAt=$startsAt->modify('+'.$film['durationMinutes'].' minutes')->modify('+'.$this->cleaningMinutes.' minutes');
        $session=new CinemaSession(Uuid::v7(),Uuid::fromString($filmId),Uuid::fromString($hallId),$startsAt,$endsAt,$price);
        $connection=$this->em->getConnection();
        $connection->beginTransaction();
        try {
            // Блокировка строки зала сериализует создание сеансов и вывод зала из эксплуатации.
            $hallStatus=$connection->fetchOne('SELECT status FROM hall WHERE id = :hall FOR UPDATE',['hall'=>$hallId]);
            if ($hallStatus !== HallStatus::Active->value) throw new HallNotFound('Активный зал не найден');
            $overlap=$connection->fetchOne(
                "SELECT 1 FROM cinema_session WHERE hall_id = :hall AND tstzrange(starts_at, ends_at, '[)') && tstzrange(:start, :end, '[)') LIMIT 1",
                ['hall'=>$hallId,'start'=>$startsAt->format('Y-m-d H:i:sP'),'end'=>$endsAt->format('Y-m-d H:i:sP')]
            );
            if ($overlap) throw new SessionAlreadyOverlaps('В этом зале уже есть сеанс в выбранное время (с учётом уборки)');
            $this->em->persist($session); $this->em->flush(); $connection->commit();
        } catch (\Throwable $e) {
            if ($connection->isTransactionActive()) $connection->rollBack();
            if ($e instanceof SessionAlreadyOverlaps) throw $e;
            if ($e instanceof UniqueConstraintViolationException) throw new SessionAlreadyOverlaps('В этом зале уже есть сеанс в выбранное время');
            throw $e;
        }
        return $session;
    }
}
