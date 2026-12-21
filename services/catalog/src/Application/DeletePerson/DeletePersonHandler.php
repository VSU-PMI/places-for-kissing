<?php

declare(strict_types=1);

namespace App\Application\DeletePerson;

use App\Domain\Film\FilmRepository;
use App\Domain\Person\PersonInUse;
use App\Domain\Person\PersonNotFound;
use App\Domain\Person\PersonRepository;
use Symfony\Component\Uid\Uuid;

final readonly class DeletePersonHandler
{
    public function __construct(
        private PersonRepository $people,
        private FilmRepository $films,
    ) {
    }

    /**
     * Человек удаляется, только если он не указан ни в одном фильме.
     *
     * @throws PersonNotFound
     * @throws PersonInUse
     */
    public function __invoke(DeletePerson $command): void
    {
        $person = Uuid::isValid($command->personId) ? $this->people->find(Uuid::fromString($command->personId)) : null;
        if ($person === null) {
            throw new PersonNotFound();
        }

        if ($this->films->isPersonUsed($person)) {
            throw new PersonInUse();
        }

        $this->people->remove($person);
    }
}
