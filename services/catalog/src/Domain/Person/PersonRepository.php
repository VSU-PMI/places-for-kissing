<?php

declare(strict_types=1);

namespace App\Domain\Person;

use Symfony\Component\Uid\Uuid;

interface PersonRepository
{
    public function find(Uuid $id): ?Person;

    /**
     * @return list<Person> люди по имени; тёзки — в порядке создания
     */
    public function all(): array;

    public function save(Person $person): void;

    public function remove(Person $person): void;
}
