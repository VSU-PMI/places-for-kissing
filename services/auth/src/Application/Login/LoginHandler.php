<?php

declare(strict_types=1);

namespace App\Application\Login;

use App\Domain\User\InvalidCredentials;
use App\Domain\User\PasswordHasher;
use App\Domain\User\TokenIssuer;
use App\Domain\User\UserRepository;

final readonly class LoginHandler
{
    public function __construct(
        private UserRepository $users,
        private PasswordHasher $passwordHasher,
        private TokenIssuer $tokenIssuer,
    ) {
    }

    /**
     * @throws InvalidCredentials если логина нет или пароль не подходит
     */
    public function __invoke(Login $command): LoginResult
    {
        $user = $this->users->findByLogin($command->login);
        if ($user === null || !$this->passwordHasher->verify($user->passwordHash(), $command->password)) {
            // Один и тот же ответ на «нет такого логина» и «неверный пароль»: не подсказываем, какие логины заняты.
            throw new InvalidCredentials();
        }

        return new LoginResult($user, $this->tokenIssuer->issue($user));
    }
}
