<?php

declare(strict_types=1);

namespace App\Application\ListPeople;

use App\Domain\Person\Person;
use App\Domain\Person\PersonRepository;

/**
 * Команды у списка нет: параметров нет.
 */
final readonly class ListPeopleHandler
{
    public function __construct(
        private PersonRepository $people,
    ) {
    }

    /**
     * @return list<Person> люди по имени
     */
    public function __invoke(): array
    {
        return $this->people->all();
    }
}
