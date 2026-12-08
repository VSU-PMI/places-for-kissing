<?php

declare(strict_types=1);

namespace App\Infrastructure\Doctrine;

use App\Domain\Film\Film;
use App\Domain\Film\FilmPerson;
use App\Domain\Film\FilmRepository;
use App\Domain\Film\FilmStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

final class DoctrineFilmRepository implements FilmRepository
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function find(Uuid $id): ?Film
    {
        return $this->entityManager->find(Film::class, $id);
    }

    public function search(?FilmStatus $status, ?Uuid $genreId, ?Uuid $personId): array
    {
        $query = $this->entityManager->createQueryBuilder()
            ->select('film')
            ->from(Film::class, 'film')
            // UUID версии 7 растёт со временем создания: фильмы с одинаковым названием идут в порядке добавления.
            ->orderBy('film.title', 'ASC')
            ->addOrderBy('film.id', 'ASC');

        if ($status !== null) {
            $query->andWhere('film.status = :status')->setParameter('status', $status->value);
        }

        // Фильтры — подзапросами, а не соединением с жанрами и участниками:
        // соединение оставило бы в ответе только отфильтрованный жанр или человека.
        if ($genreId !== null) {
            $query->andWhere(':genreId MEMBER OF film.genres')->setParameter('genreId', $genreId, UuidType::NAME);
        }

        if ($personId !== null) {
            $query->andWhere(sprintf(
                'EXISTS (SELECT participant FROM %s participant WHERE participant.film = film AND IDENTITY(participant.person) = :personId)',
                FilmPerson::class,
            ))->setParameter('personId', $personId, UuidType::NAME);
        }

        return array_values($query->getQuery()->getResult());
    }

    public function save(Film $film): void
    {
        $this->entityManager->persist($film);
        $this->entityManager->flush();
    }
}
