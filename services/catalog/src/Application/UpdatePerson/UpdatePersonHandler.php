<?php

declare(strict_types=1);

namespace App\Application\UpdatePerson;

use App\Domain\Person\Person;
use App\Domain\Person\PersonNotFound;
use App\Domain\Person\PersonRepository;
use Symfony\Component\Uid\Uuid;

final readonly class UpdatePersonHandler
{
    public function __construct(
        private PersonRepository $people,
    ) {
    }

    /**
     * @throws PersonNotFound
     */
    public function __invoke(UpdatePerson $command): Person
    {
        $person = Uuid::isValid($command->personId) ? $this->people->find(Uuid::fromString($command->personId)) : null;
        if ($person === null) {
            throw new PersonNotFound();
        }

        $person->rename($command->name);
        $this->people->save($person);

        return $person;
    }
}
