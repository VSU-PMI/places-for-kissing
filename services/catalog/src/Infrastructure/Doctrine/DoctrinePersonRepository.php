<?php

declare(strict_types=1);

namespace App\Infrastructure\Doctrine;

use App\Domain\Person\Person;
use App\Domain\Person\PersonInUse;
use App\Domain\Person\PersonRepository;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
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

    public function findMany(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return array_values($this->entityManager->createQueryBuilder()
            ->select('person')
            ->from(Person::class, 'person')
            ->where('person.id IN (:ids)')
            ->setParameter('ids', array_map(static fn (Uuid $id): string => $id->toRfc4122(), $ids), ArrayParameterType::STRING)
            ->getQuery()
            ->getResult());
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

        try {
            $this->entityManager->flush();
        } catch (ForeignKeyConstraintViolationException) {
            // Человека успели указать в фильме между проверкой и удалением: удалить его не дал внешний ключ film_person.
            throw new PersonInUse();
        }
    }
}
