<?php

declare(strict_types=1);

namespace App\Domain\Person;

use Symfony\Component\Uid\Uuid;

interface PersonRepository
{
    public function find(Uuid $id): ?Person;

    /**
     * Люди с этими id; тех, кого нет, в ответе просто не будет.
     *
     * @param list<Uuid> $ids
     *
     * @return list<Person> в произвольном порядке
     */
    public function findMany(array $ids): array;

    /**
     * @return list<Person> люди по имени; тёзки — в порядке создания
     */
    public function all(): array;

    public function save(Person $person): void;

    /**
     * @throws PersonInUse если человек указан в фильме
     */
    public function remove(Person $person): void;
}
