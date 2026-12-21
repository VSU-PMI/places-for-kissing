<?php

declare(strict_types=1);

namespace App\Domain\User;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * Пользователь системы. Логин уникален без учёта регистра:
 * за это отвечает правило сравнения case_insensitive в базе.
 * Таблица называется app_user: user — зарезервированное слово PostgreSQL.
 */
#[ORM\Entity]
#[ORM\Table(name: 'app_user')]
class User
{
    public const int LOGIN_MAX_LENGTH = 100;

    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    private Uuid $id;

    #[ORM\Column(length: self::LOGIN_MAX_LENGTH, unique: true, options: ['collation' => 'case_insensitive'])]
    private string $login;

    #[ORM\Column]
    private string $passwordHash;

    #[ORM\Column(enumType: Role::class)]
    private Role $role;

    public function __construct(Uuid $id, string $login, string $passwordHash, Role $role)
    {
        $this->id = $id;
        $this->login = $login;
        $this->passwordHash = $passwordHash;
        $this->role = $role;
    }

    public function id(): Uuid
    {
        return $this->id;
    }

    public function login(): string
    {
        return $this->login;
    }

    public function passwordHash(): string
    {
        return $this->passwordHash;
    }

    public function role(): Role
    {
        return $this->role;
    }
}
