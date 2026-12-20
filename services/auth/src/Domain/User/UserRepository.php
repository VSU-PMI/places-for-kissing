<?php

declare(strict_types=1);

namespace App\Domain\User;

use Symfony\Component\Uid\Uuid;

interface UserRepository
{
    public function find(Uuid $id): ?User;

    /**
     * Поиск без учёта регистра: «admin» находит «Admin».
     */
    public function findByLogin(string $login): ?User;

    /**
     * @throws LoginAlreadyTaken если логин уже занят
     */
    public function save(User $user): void;
}
