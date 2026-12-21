<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Doctrine;

use App\Domain\Film\AgeRating;
use App\Domain\Film\Film;
use App\Domain\Film\FilmRepository;
use App\Domain\Film\FilmStatus;
use App\Domain\Genre\Genre;
use App\Domain\Person\Person;
use App\Infrastructure\Doctrine\DoctrineFilmRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

/**
 * Сохранение фильма с жанрами и участниками. Каждый фильм перечитывается из базы
 * после очистки EntityManager, чтобы проверять сохранённое, а не объекты в памяти.
 */
final class DoctrineFilmRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private FilmRepository $films;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->films = new DoctrineFilmRepository($this->entityManager);
        $this->entityManager->getConnection()->executeStatement('TRUNCATE film, genre, person CASCADE');
    }

    public function testSavesFilmWithGenresAndParticipants(): void
    {
        $thriller = $this->genre('Триллер');
        $action = $this->genre('боевик');
        $tarantino = $this->person('Квентин Тарантино');
        $thurman = $this->person('Ума Турман');
        $film = $this->film('Убить Билла', [$action, $thriller], [$tarantino], [$thurman, $tarantino]);

        $saved = $this->reload($film);

        self::assertSame('Убить Билла', $saved->title());
        self::assertSame(111, $saved->durationMinutes());
        self::assertSame(AgeRating::EighteenPlus, $saved->ageRating());
        self::assertSame(FilmStatus::InRotation, $saved->status());
        self::assertSame(['боевик', 'Триллер'], self::names($saved->genres()));
        self::assertSame(['Квентин Тарантино'], self::names($saved->directors()));
        // Один человек может быть и режиссёром, и актёром одного фильма.
        self::assertSame(['Ума Турман', 'Квентин Тарантино'], self::names($saved->actors()));
    }

    public function testUpdateKeepsParticipantsThatStayAndReordersThem(): void
    {
        $tarantino = $this->person('Квентин Тарантино');
        $thurman = $this->person('Ума Турман');
        $liu = $this->person('Люси Лью');
        $fox = $this->person('Вивика А. Фокс');
        $action = $this->genre('Боевик');
        $crime = $this->genre('Криминал');
        $film = $this->film('Убить Билла', [$action], [$tarantino], [$thurman, $liu, $fox]);

        $saved = $this->reload($film);
        // Тарантино остаётся режиссёром, Фокс переезжает вперёд, Лью уходит, Тарантино добавляется актёром.
        $saved->update(
            'Убить Билла. Фильм 1',
            112,
            'Новое описание',
            AgeRating::SixteenPlus,
            [$this->reloadGenre($action), $this->reloadGenre($crime)],
            [$this->reloadPerson($tarantino)],
            [$this->reloadPerson($fox), $this->reloadPerson($thurman), $this->reloadPerson($tarantino)],
        );
        $this->films->save($saved);

        $updated = $this->reload($saved);
        self::assertSame('Убить Билла. Фильм 1', $updated->title());
        self::assertSame(['Боевик', 'Криминал'], self::names($updated->genres()));
        self::assertSame(['Квентин Тарантино'], self::names($updated->directors()));
        self::assertSame(['Вивика А. Фокс', 'Ума Турман', 'Квентин Тарантино'], self::names($updated->actors()));
    }

    public function testUpdateWritesOnlyChangedGenres(): void
    {
        $action = $this->genre('Боевик');
        $drama = $this->genre('Драма');
        $crime = $this->genre('Криминал');
        $film = $this->film('Убить Билла', [$drama, $crime], [], []);
        $before = $this->genreRowVersions($film);

        $saved = $this->reload($film);
        // Драма остаётся, Криминал уходит, Боевик добавляется.
        $saved->update(
            $saved->title(),
            $saved->durationMinutes(),
            $saved->description(),
            $saved->ageRating(),
            [$this->reloadGenre($action), $this->reloadGenre($drama)],
            [],
            [],
        );
        $this->films->save($saved);

        $after = $this->genreRowVersions($film);
        self::assertEqualsCanonicalizing([(string) $action->id(), (string) $drama->id()], array_keys($after));
        self::assertSame($before[(string) $drama->id()], $after[(string) $drama->id()], 'Строка оставшегося жанра не должна перезаписываться');
    }

    public function testSearchesByTitleWithCombinedFilters(): void
    {
        $action = $this->genre('Боевик');
        $drama = $this->genre('Драма');
        $tarantino = $this->person('Квентин Тарантино');
        $thurman = $this->person('Ума Турман');
        $this->film('криминальное чтиво', [$drama, $action], [$tarantino], [$thurman]);
        $killBill = $this->film('Убить Билла', [$action], [$tarantino], [$thurman]);
        $this->film('Амели', [$drama], [], []);
        $killBill->changeStatus(FilmStatus::Withdrawn);
        $this->films->save($killBill);
        $this->entityManager->clear();

        self::assertSame(['Амели', 'криминальное чтиво', 'Убить Билла'], self::titles($this->films->search(null, null, null)));
        self::assertSame(['Амели', 'криминальное чтиво'], self::titles($this->films->search(FilmStatus::InRotation, null, null)));
        self::assertSame(['криминальное чтиво', 'Убить Билла'], self::titles($this->films->search(null, $action->id(), null)));
        self::assertSame(['криминальное чтиво'], self::titles($this->films->search(FilmStatus::InRotation, $action->id(), $thurman->id())));
        self::assertSame([], self::titles($this->films->search(null, null, Uuid::v7())));

        // Фильтр по жанру не обрезает остальные жанры фильма.
        $found = $this->films->search(null, $action->id(), null);
        self::assertSame(['Боевик', 'Драма'], self::names($found[0]->genres()));
    }

    /**
     * Проверяется напрямую: в API ошибку здесь скрыла бы страховка внешними ключами при удалении.
     */
    public function testTellsWhetherGenreOrPersonIsUsedInFilms(): void
    {
        $action = $this->genre('Боевик');
        $drama = $this->genre('Драма');
        $tarantino = $this->person('Квентин Тарантино');
        $thurman = $this->person('Ума Турман');
        $tautou = $this->person('Одри Тоту');
        $film = $this->film('Убить Билла', [$action], [$tarantino], [$thurman]);
        $film->changeStatus(FilmStatus::Withdrawn);
        $this->films->save($film);

        self::assertTrue($this->films->isGenreUsed($action));
        self::assertFalse($this->films->isGenreUsed($drama));
        self::assertTrue($this->films->isPersonUsed($tarantino), 'режиссёр');
        self::assertTrue($this->films->isPersonUsed($thurman), 'актриса');
        self::assertFalse($this->films->isPersonUsed($tautou));
    }

    private function genre(string $name): Genre
    {
        $genre = new Genre(Uuid::v7(), $name);
        $this->entityManager->persist($genre);
        $this->entityManager->flush();

        return $genre;
    }

    private function person(string $name): Person
    {
        $person = new Person(Uuid::v7(), $name);
        $this->entityManager->persist($person);
        $this->entityManager->flush();

        return $person;
    }

    /**
     * @param list<Genre>  $genres
     * @param list<Person> $directors
     * @param list<Person> $actors
     */
    private function film(string $title, array $genres, array $directors, array $actors): Film
    {
        $film = new Film(Uuid::v7(), $title, 111, 'Описание', AgeRating::EighteenPlus, $genres, $directors, $actors);
        $this->films->save($film);

        return $film;
    }

    private function reload(Film $film): Film
    {
        $this->entityManager->clear();
        $reloaded = $this->films->find($film->id());
        self::assertNotNull($reloaded);

        return $reloaded;
    }

    /**
     * Номер транзакции, записавшей строку (xmin): если строку удалить и вставить заново, он изменится.
     *
     * @return array<string, string> идентификатор жанра → xmin
     */
    private function genreRowVersions(Film $film): array
    {
        return $this->entityManager->getConnection()->fetchAllKeyValue(
            'SELECT genre_id, xmin::text FROM film_genre WHERE film_id = ?',
            [(string) $film->id()],
        );
    }

    private function reloadGenre(Genre $genre): Genre
    {
        return $this->entityManager->find(Genre::class, $genre->id()) ?? throw new \LogicException('Genre is gone');
    }

    private function reloadPerson(Person $person): Person
    {
        return $this->entityManager->find(Person::class, $person->id()) ?? throw new \LogicException('Person is gone');
    }

    /**
     * @param list<Genre|Person> $items
     *
     * @return list<string>
     */
    private static function names(array $items): array
    {
        return array_map(static fn (Genre|Person $item): string => $item->name(), $items);
    }

    /**
     * @param list<Film> $films
     *
     * @return list<string>
     */
    private static function titles(array $films): array
    {
        return array_map(static fn (Film $film): string => $film->title(), $films);
    }
}
