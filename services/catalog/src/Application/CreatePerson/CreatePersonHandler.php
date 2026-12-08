<?php

declare(strict_types=1);

namespace App\Application\CreatePerson;

use App\Domain\Person\Person;
use App\Domain\Person\PersonRepository;
use Symfony\Component\Uid\Uuid;

final readonly class CreatePersonHandler
{
    public function __construct(
        private PersonRepository $people,
    ) {
    }

    /**
     * Повтор имени не проверяется: тёзки — разные люди.
     */
    public function __invoke(CreatePerson $command): Person
    {
        $person = new Person(Uuid::v7(), $command->name);
        $this->people->save($person);

        return $person;
    }
}
