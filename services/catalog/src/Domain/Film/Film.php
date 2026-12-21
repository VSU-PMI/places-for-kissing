<?php

declare(strict_types=1);

namespace App\Domain\Film;

use App\Domain\Audit\AuditCreatedAt;
use App\Domain\Audit\AuditFields;
use App\Domain\Genre\Genre;
use App\Domain\Person\Person;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * Фильм. Не удаляется: снимается с проката сменой статуса.
 * Название не уникально (бывают ремейки); правило сравнения case_insensitive — для алфавитного порядка списка.
 */
#[ORM\Entity]
#[ORM\Table(name: 'film')]
class Film
{
    use AuditFields;
    use AuditCreatedAt;

    public const int TITLE_MAX_LENGTH = 255;
    public const int DESCRIPTION_MAX_LENGTH = 10000;
    public const int DURATION_MIN_MINUTES = 1;
    public const int DURATION_MAX_MINUTES = 600;
    public const int GENRES_MAX_COUNT = 10;
    public const int DIRECTORS_MAX_COUNT = 10;
    public const int ACTORS_MAX_COUNT = 50;

    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    private Uuid $id;

    #[ORM\Column(length: self::TITLE_MAX_LENGTH, options: ['collation' => 'case_insensitive'])]
    private string $title;

    #[ORM\Column]
    private int $durationMinutes;

    #[ORM\Column(type: Types::TEXT)]
    private string $description;

    #[ORM\Column(length: 3, enumType: AgeRating::class)]
    private AgeRating $ageRating;

    #[ORM\Column(length: 11, enumType: FilmStatus::class)]
    private FilmStatus $status;

    /**
     * Таблица film_genre без своих данных: её ведёт Doctrine.
     * Doctrine по умолчанию удалил бы строку связи вместе с жанром; RESTRICT запрещает удалять жанр, указанный в фильме.
     *
     * @var Collection<int, Genre>
     */
    #[ORM\ManyToMany(targetEntity: Genre::class)]
    #[ORM\JoinTable(name: 'film_genre')]
    #[ORM\InverseJoinColumn(name: 'genre_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    #[ORM\OrderBy(['name' => 'ASC'])]
    private Collection $genres;

    /**
     * Режиссёры и актёры вместе, таблица film_person.
     *
     * @var Collection<int, FilmPerson>
     */
    #[ORM\OneToMany(targetEntity: FilmPerson::class, mappedBy: 'film', cascade: ['persist'], orphanRemoval: true)]
    private Collection $participants;

    /**
     * Новый фильм сразу в прокате.
     *
     * @param list<Genre>  $genres    в том порядке, в каком их отдавать (по названию)
     * @param list<Person> $directors в заданном порядке
     * @param list<Person> $actors    в порядке титров
     */
    public function __construct(
        Uuid $id,
        string $title,
        int $durationMinutes,
        string $description,
        AgeRating $ageRating,
        array $genres,
        array $directors,
        array $actors,
    ) {
        $this->id = $id;
        $this->status = FilmStatus::InRotation;
        $this->genres = new ArrayCollection();
        $this->participants = new ArrayCollection();
        $this->update($title, $durationMinutes, $description, $ageRating, $genres, $directors, $actors);
    }

    /**
     * Заменяет все данные фильма, кроме статуса.
     *
     * @param list<Genre>  $genres
     * @param list<Person> $directors
     * @param list<Person> $actors
     */
    public function update(
        string $title,
        int $durationMinutes,
        string $description,
        AgeRating $ageRating,
        array $genres,
        array $directors,
        array $actors,
    ): void {
        $this->title = $title;
        $this->durationMinutes = $durationMinutes;
        $this->description = $description;
        $this->ageRating = $ageRating;

        // Не clear(): он удалил бы и вставил заново все строки film_genre, даже если жанры не изменились.
        // После поштучной замены Doctrine сравнивает состав с прежним и записывает только разницу.
        foreach ($this->genres->toArray() as $genre) {
            $this->genres->removeElement($genre);
        }
        foreach ($genres as $genre) {
            $this->genres->add($genre);
        }

        $this->replaceParticipants([PersonRole::Director->value => $directors, PersonRole::Actor->value => $actors]);
    }

    public function changeStatus(FilmStatus $status): void
    {
        $this->status = $status;
    }

    public function id(): Uuid
    {
        return $this->id;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function durationMinutes(): int
    {
        return $this->durationMinutes;
    }

    public function description(): string
    {
        return $this->description;
    }

    public function ageRating(): AgeRating
    {
        return $this->ageRating;
    }

    public function status(): FilmStatus
    {
        return $this->status;
    }

    /**
     * @return list<Genre> по названию
     */
    public function genres(): array
    {
        return array_values($this->genres->toArray());
    }

    /**
     * @return list<Person> в заданном порядке
     */
    public function directors(): array
    {
        return $this->peopleIn(PersonRole::Director);
    }

    /**
     * @return list<Person> в порядке титров
     */
    public function actors(): array
    {
        return $this->peopleIn(PersonRole::Actor);
    }

    /**
     * Сравнивает старый и новый состав, а не заменяет его целиком.
     *
     * Ключ участия — фильм, человек и роль. Если убрать участника и добавить на его место
     * новый объект с тем же ключом, Doctrine откажется сохранять: в одной единице работы
     * не может быть двух объектов с одним ключом (EntityIdentityCollisionException).
     * Поэтому совпавшим участникам меняется только место в титрах.
     *
     * @param array<string, list<Person>> $peopleByRole значение роли → люди по порядку
     */
    private function replaceParticipants(array $peopleByRole): void
    {
        /** @var array<string, array{Person, PersonRole, int}> $wanted */
        $wanted = [];
        foreach ($peopleByRole as $roleValue => $people) {
            $role = PersonRole::from($roleValue);
            foreach (array_values($people) as $position => $person) {
                $wanted[self::participantKey($person, $role)] = [$person, $role, $position];
            }
        }

        foreach ($this->participants->toArray() as $participant) {
            $key = self::participantKey($participant->person(), $participant->role());
            if (isset($wanted[$key])) {
                $participant->moveTo($wanted[$key][2]);
                unset($wanted[$key]);
            } else {
                $this->participants->removeElement($participant);
            }
        }

        foreach ($wanted as [$person, $role, $position]) {
            $this->participants->add(new FilmPerson($this, $person, $role, $position));
        }
    }

    /**
     * @return list<Person>
     */
    private function peopleIn(PersonRole $role): array
    {
        $participants = array_filter(
            $this->participants->toArray(),
            static fn (FilmPerson $participant): bool => $participant->role() === $role,
        );
        usort($participants, static fn (FilmPerson $a, FilmPerson $b): int => $a->position() <=> $b->position());

        return array_map(static fn (FilmPerson $participant): Person => $participant->person(), $participants);
    }

    private static function participantKey(Person $person, PersonRole $role): string
    {
        return $person->id()->toRfc4122() . ' ' . $role->value;
    }
}
