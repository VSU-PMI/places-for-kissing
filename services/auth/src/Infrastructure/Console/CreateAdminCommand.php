<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Application\CreateUser\CreateUser;
use App\Application\CreateUser\CreateUserHandler;
use App\Domain\User\LoginAlreadyTaken;
use App\Domain\User\Role;
use App\Infrastructure\Http\AuthController;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Заводит первого администратора: публичной регистрации для роли admin нет.
 * Пароль читается скрытым вводом, в аргументах не передаётся.
 */
#[AsCommand(name: 'app:create-admin', description: 'Создать пользователя с ролью администратора')]
final class CreateAdminCommand extends Command
{
    public function __construct(
        private readonly CreateUserHandler $createUser,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('login', InputArgument::REQUIRED, 'Логин администратора');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $login = trim((string) $input->getArgument('login'));

        $password = (string) $io->askHidden('Пароль администратора');
        $length = mb_strlen($password);
        if ($length < AuthController::PASSWORD_MIN_LENGTH || $length > AuthController::PASSWORD_MAX_LENGTH) {
            $io->error(sprintf('Пароль должен быть от %d до %d символов', AuthController::PASSWORD_MIN_LENGTH, AuthController::PASSWORD_MAX_LENGTH));

            return Command::INVALID;
        }

        try {
            $user = ($this->createUser)(new CreateUser($login, $password, Role::Admin));
        } catch (LoginAlreadyTaken $error) {
            $io->error($error->getMessage());

            return Command::FAILURE;
        }

        $io->success(sprintf('Администратор создан: %s (%s)', $user->login(), $user->id()->toRfc4122()));

        return Command::SUCCESS;
    }
}
