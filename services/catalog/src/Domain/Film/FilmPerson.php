<?php

declare(strict_types=1);

namespace App\Domain\Film;

use App\Domain\Person\Person;
use Doctrine\ORM\Mapping as ORM;

/**
 * Участие человека в фильме: роль и место в титрах.
 *
 * Отдельная сущность, а не связь «многие ко многим»: у связи есть свои данные (роль, порядок),
 * а таблицу связи Doctrine ведёт только без дополнительных колонок.
 * Создаётся и меняется только через Film.
 */
#[ORM\Entity]
#[ORM\Table(name: 'film_person')]
class FilmPerson
{
    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: Film::class, inversedBy: 'participants')]
    #[ORM\JoinColumn(nullable: false)]
    private Film $film;

    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: Person::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Person $person;

    #[ORM\Id]
    #[ORM\Column(length: 8, enumType: PersonRole::class)]
    private PersonRole $role;

    /**
     * Место среди людей той же роли в этом фильме, с нуля.
     */
    #[ORM\Column]
    private int $position;

    public function __construct(Film $film, Person $person, PersonRole $role, int $position)
    {
        $this->film = $film;
        $this->person = $person;
        $this->role = $role;
        $this->position = $position;
    }

    public function person(): Person
    {
        return $this->person;
    }

    public function role(): PersonRole
    {
        return $this->role;
    }

    public function position(): int
    {
        return $this->position;
    }

    public function moveTo(int $position): void
    {
        $this->position = $position;
    }
}
