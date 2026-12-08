<?php

declare(strict_types=1);

namespace App\Infrastructure\Doctrine;

use App\Domain\Person\Person;
use App\Domain\Person\PersonRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final class DoctrinePersonRepository implements PersonRepository
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function find(Uuid $id): ?Person
    {
        return $this->entityManager->find(Person::class, $id);
    }

    public function all(): array
    {
        // UUID версии 7 растёт со временем создания, поэтому тёзки идут в порядке добавления.
        return array_values($this->entityManager->getRepository(Person::class)->findBy([], ['name' => 'ASC', 'id' => 'ASC']));
    }

    public function save(Person $person): void
    {
        $this->entityManager->persist($person);
        $this->entityManager->flush();
    }

    public function remove(Person $person): void
    {
        $this->entityManager->remove($person);
        $this->entityManager->flush();
    }
}
