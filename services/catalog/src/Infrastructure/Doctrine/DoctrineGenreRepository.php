<?php

declare(strict_types=1);

namespace App\Infrastructure\Doctrine;

use App\Domain\Genre\Genre;
use App\Domain\Genre\GenreAlreadyExists;
use App\Domain\Genre\GenreRepository;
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
        $this->entityManager->flush();
    }
}
