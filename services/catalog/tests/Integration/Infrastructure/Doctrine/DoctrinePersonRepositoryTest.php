<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Doctrine;

use App\Domain\Film\AgeRating;
use App\Domain\Film\Film;
use App\Domain\Person\Person;
use App\Domain\Person\PersonInUse;
use App\Infrastructure\Doctrine\DoctrinePersonRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

final class DoctrinePersonRepositoryTest extends KernelTestCase
{
    /**
     * Страховка на случай, когда человека указали в фильме между проверкой в DeletePersonHandler и удалением.
     * Проверку обработчика здесь обходим: репозиторий вызывается напрямую.
     */
    public function testRemovingPersonUsedInFilmReportsPersonInUse(): void
    {
        self::bootKernel();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->getConnection()->executeStatement('TRUNCATE film, genre, person CASCADE');
        $person = new Person(Uuid::v7(), 'Квентин Тарантино');
        $entityManager->persist($person);
        $entityManager->persist(new Film(Uuid::v7(), 'Убить Билла', 111, '', AgeRating::EighteenPlus, [], [$person], []));
        $entityManager->flush();
        $entityManager->clear();
        $people = new DoctrinePersonRepository($entityManager);
        $saved = $people->find($person->id());
        self::assertNotNull($saved);

        $this->expectException(PersonInUse::class);

        $people->remove($saved);
    }
}
