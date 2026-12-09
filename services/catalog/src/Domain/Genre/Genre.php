<?php

declare(strict_types=1);

namespace App\Domain\Genre;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * Жанр из справочника. Название уникально без учёта регистра:
 * за это отвечает правило сравнения case_insensitive в базе.
 */
#[ORM\Entity]
#[ORM\Table(name: 'genre')]
class Genre
{
    public const int NAME_MAX_LENGTH = 100;

    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    private Uuid $id;

    #[ORM\Column(length: self::NAME_MAX_LENGTH, unique: true, options: ['collation' => 'case_insensitive'])]
    private string $name;

    public function __construct(Uuid $id, string $name)
    {
        $this->id = $id;
        $this->name = $name;
    }

    public function id(): Uuid
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function rename(string $name): void
    {
        $this->name = $name;
    }
}
