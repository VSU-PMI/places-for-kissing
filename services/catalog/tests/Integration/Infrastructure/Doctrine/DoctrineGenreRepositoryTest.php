<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Doctrine;

use App\Domain\Film\AgeRating;
use App\Domain\Film\Film;
use App\Domain\Genre\Genre;
use App\Domain\Genre\GenreInUse;
use App\Infrastructure\Doctrine\DoctrineGenreRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

final class DoctrineGenreRepositoryTest extends KernelTestCase
{
    /**
     * Страховка на случай, когда жанр указали в фильме между проверкой в DeleteGenreHandler и удалением.
     * Проверку обработчика здесь обходим: репозиторий вызывается напрямую.
     */
    public function testRemovingGenreUsedInFilmReportsGenreInUse(): void
    {
        self::bootKernel();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->getConnection()->executeStatement('TRUNCATE film, genre, person CASCADE');
        $genre = new Genre(Uuid::v7(), 'Боевик');
        $entityManager->persist($genre);
        $entityManager->persist(new Film(Uuid::v7(), 'Убить Билла', 111, '', AgeRating::EighteenPlus, [$genre], [], []));
        $entityManager->flush();
        $entityManager->clear();
        $genres = new DoctrineGenreRepository($entityManager);
        $saved = $genres->find($genre->id());
        self::assertNotNull($saved);

        $this->expectException(GenreInUse::class);

        $genres->remove($saved);
    }
}
