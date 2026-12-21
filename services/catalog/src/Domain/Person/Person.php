<?php

declare(strict_types=1);

namespace App\Domain\Person;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * Человек из справочника: режиссёр или актёр. Имена не уникальны: тёзки — разные люди.
 * Правило сравнения case_insensitive нужно для алфавитного порядка списка.
 */
#[ORM\Entity]
#[ORM\Table(name: 'person')]
class Person
{
    public const int NAME_MAX_LENGTH = 255;

    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    private Uuid $id;

    #[ORM\Column(length: self::NAME_MAX_LENGTH, options: ['collation' => 'case_insensitive'])]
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
