<?php

declare(strict_types=1);

namespace App\Application\DeletePerson;

use App\Domain\Person\PersonNotFound;
use App\Domain\Person\PersonRepository;
use Symfony\Component\Uid\Uuid;

final readonly class DeletePersonHandler
{
    public function __construct(
        private PersonRepository $people,
    ) {
    }

    /**
     * Проверка «человек указан в фильмах» (PERSON_IN_USE) появится вместе с фильмами.
     *
     * @throws PersonNotFound
     */
    public function __invoke(DeletePerson $command): void
    {
        $person = Uuid::isValid($command->personId) ? $this->people->find(Uuid::fromString($command->personId)) : null;
        if ($person === null) {
            throw new PersonNotFound();
        }

        $this->people->remove($person);
    }
}
