<?php

declare(strict_types=1);

namespace App\Application\RegisterViewer;

use App\Domain\User\LoginAlreadyTaken;
use App\Domain\User\PasswordHasher;
use App\Domain\User\Role;
use App\Domain\User\User;
use App\Domain\User\UserRepository;
use Symfony\Component\Uid\Uuid;

/**
 * Саморегистрация зрителя (п.5 ТЗ): роль всегда viewer.
 */
final readonly class RegisterViewerHandler
{
    public function __construct(
        private UserRepository $users,
        private PasswordHasher $passwordHasher,
    ) {
    }

    /**
     * @throws LoginAlreadyTaken
     */
    public function __invoke(RegisterViewer $command): User
    {
        if ($this->users->findByLogin($command->login) !== null) {
            throw new LoginAlreadyTaken($command->login);
        }

        // UUID версии 7 начинается со времени создания: новые записи ложатся в конец индекса.
        $user = new User(Uuid::v7(), $command->login, $this->passwordHasher->hash($command->password), Role::Viewer);
        $this->users->save($user);

        return $user;
    }
}
