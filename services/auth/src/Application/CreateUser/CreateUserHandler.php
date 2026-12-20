<?php

declare(strict_types=1);

namespace App\Application\CreateUser;

use App\Domain\User\LoginAlreadyTaken;
use App\Domain\User\PasswordHasher;
use App\Domain\User\User;
use App\Domain\User\UserRepository;
use Symfony\Component\Uid\Uuid;

/**
 * Создание пользователя с заданной ролью. Так администратор заводит кассиров, других админов и зрителей.
 */
final readonly class CreateUserHandler
{
    public function __construct(
        private UserRepository $users,
        private PasswordHasher $passwordHasher,
    ) {
    }

    /**
     * @throws LoginAlreadyTaken
     */
    public function __invoke(CreateUser $command): User
    {
        if ($this->users->findByLogin($command->login) !== null) {
            throw new LoginAlreadyTaken($command->login);
        }

        $user = new User(Uuid::v7(), $command->login, $this->passwordHasher->hash($command->password), $command->role);
        $this->users->save($user);

        return $user;
    }
}
