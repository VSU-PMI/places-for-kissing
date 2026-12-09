<?php

declare(strict_types=1);

namespace App\Application\GetPerson;

use App\Domain\Person\Person;
use App\Domain\Person\PersonNotFound;
use App\Domain\Person\PersonRepository;
use Symfony\Component\Uid\Uuid;

final readonly class GetPersonHandler
{
    public function __construct(
        private PersonRepository $people,
    ) {
    }

    /**
     * @throws PersonNotFound
     */
    public function __invoke(GetPerson $query): Person
    {
        // Строка из адреса, не похожая на UUID, означает то же, что неизвестный человек.
        $person = Uuid::isValid($query->personId) ? $this->people->find(Uuid::fromString($query->personId)) : null;
        if ($person === null) {
            throw new PersonNotFound();
        }

        return $person;
    }
}
