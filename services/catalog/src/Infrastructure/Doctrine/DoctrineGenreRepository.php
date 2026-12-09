<?php

declare(strict_types=1);

namespace App\Infrastructure\Doctrine;

use App\Domain\Genre\Genre;
use App\Domain\Genre\GenreAlreadyExists;
use App\Domain\Genre\GenreInUse;
use App\Domain\Genre\GenreRepository;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final class DoctrineGenreRepository implements GenreRepository
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function find(Uuid $id): ?Genre
    {
        return $this->entityManager->find(Genre::class, $id);
    }

    public function findByName(string $name): ?Genre
    {
        return $this->entityManager->getRepository(Genre::class)->findOneBy(['name' => $name]);
    }

    public function findMany(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return array_values($this->entityManager->createQueryBuilder()
            ->select('genre')
            ->from(Genre::class, 'genre')
            ->where('genre.id IN (:ids)')
            ->orderBy('genre.name', 'ASC')
            ->setParameter('ids', array_map(static fn (Uuid $id): string => $id->toRfc4122(), $ids), ArrayParameterType::STRING)
            ->getQuery()
            ->getResult());
    }

    public function all(): array
    {
        return array_values($this->entityManager->getRepository(Genre::class)->findBy([], ['name' => 'ASC']));
    }

    public function save(Genre $genre): void
    {
        $this->entityManager->persist($genre);

        try {
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            // Жанр с тем же названием успели добавить между проверкой и сохранением.
            throw new GenreAlreadyExists($genre->name());
        }
    }

    public function remove(Genre $genre): void
    {
        $this->entityManager->remove($genre);

        try {
            $this->entityManager->flush();
        } catch (ForeignKeyConstraintViolationException) {
            // Жанр успели указать в фильме между проверкой и удалением: удалить его не дал внешний ключ film_genre.
            throw new GenreInUse();
        }
    }
}
