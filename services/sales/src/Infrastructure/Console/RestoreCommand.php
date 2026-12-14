<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Infrastructure\Backup\DatabaseBackup;
use App\Infrastructure\Backup\DatabaseNotEmpty;
use App\Infrastructure\Backup\InvalidSnapshot;
use App\Infrastructure\Backup\Snapshot;
use Doctrine\DBAL\Exception as DatabaseError;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Восстанавливает данные сервиса из файла выгрузки. Без --replace работает только с пустой базой.
 */
#[AsCommand(name: 'app:restore', description: 'Восстановить данные сервиса из JSON-файла выгрузки')]
final class RestoreCommand extends Command
{
    public function __construct(
        private readonly DatabaseBackup $backup,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('file', InputArgument::REQUIRED, 'Файл выгрузки')
            ->addOption('replace', null, InputOption::VALUE_NONE, 'Стереть имеющиеся данные и заменить их данными из файла');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $file = (string) $input->getArgument('file');

        $json = is_file($file) ? file_get_contents($file) : false;
        if ($json === false) {
            $io->error(sprintf('Файл не найден или недоступен: %s', $file));

            return Command::FAILURE;
        }

        try {
            $restored = $this->backup->restore(Snapshot::fromJson($json, DatabaseBackup::SERVICE), (bool) $input->getOption('replace'));
        } catch (InvalidSnapshot $exception) {
            $io->error('Файл выгрузки не подходит: ' . $exception->getMessage());

            return Command::FAILURE;
        } catch (DatabaseNotEmpty $exception) {
            $io->error($exception->getMessage() . '. Чтобы заменить данные, добавьте --replace');

            return Command::FAILURE;
        } catch (DatabaseError $exception) {
            // Транзакция уже откатана: база осталась такой, какой была до команды.
            $io->error('База отклонила данные из файла, ничего не изменено: ' . $exception->getMessage());

            return Command::FAILURE;
        }

        foreach ($restored as $table => $count) {
            $io->writeln(sprintf('%s: %d', $table, $count));
        }
        $io->success('Данные восстановлены');

        return Command::SUCCESS;
    }
}
