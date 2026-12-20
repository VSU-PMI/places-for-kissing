<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Infrastructure\Backup\DatabaseBackup;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Выгружает все данные сервиса в файл scheduling-ГГГГ-ММ-ДД.json. Повторная выгрузка в тот же день заменяет файл.
 * Каталог по умолчанию задаёт переменная окружения EXPORT_DIR.
 */
#[AsCommand(name: 'app:export', description: 'Выгрузить данные сервиса в JSON-файл')]
final class ExportCommand extends Command
{
    public function __construct(
        private readonly DatabaseBackup $backup,
        #[Autowire('%env(EXPORT_DIR)%')]
        private readonly string $defaultDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('retain', null, InputOption::VALUE_REQUIRED, 'Сколько последних выгрузок оставить');
        $this->addOption('dir', 'd', InputOption::VALUE_REQUIRED, 'Каталог для файла (по умолчанию EXPORT_DIR)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dir = rtrim((string) ($input->getOption('dir') ?? $this->defaultDir), '/');

        $retain = $input->getOption('retain');
        if ($retain !== null && filter_var($retain, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            $io->error('Параметр --retain должен быть положительным целым числом');

            return Command::INVALID;
        }

        $snapshot = $this->backup->export();

        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            $io->error(sprintf('Не удалось создать каталог %s', $dir));

            return Command::FAILURE;
        }

        $path = sprintf('%s/%s-%s.json', $dir, $snapshot->service, $snapshot->exportedAt->format('Y-m-d'));
        // Сначала временный файл: оборванная запись не испортит прежнюю выгрузку.
        $json = $snapshot->toJson() . "\n";
        $temporary = tempnam($dir, '.export-');
        if ($temporary === false) {
            $io->error('Could not create temporary export file');

            return Command::FAILURE;
        }
        if (file_put_contents($temporary, $json) !== strlen($json) || !rename($temporary, $path)) {
            @unlink($temporary);
            $io->error(sprintf('Не удалось записать файл %s', $path));

            return Command::FAILURE;
        }

        foreach ($snapshot->tables as $table => $rows) {
            $io->writeln(sprintf('%s: %d', $table, count($rows)));
        }
        $io->success('Выгрузка записана: ' . $path);

        if ($retain !== null) {
            $files = scandir($dir, SCANDIR_SORT_DESCENDING);
            if ($files === false) {
                $io->error('Не удалось прочитать каталог выгрузок');

                return Command::FAILURE;
            }

            $pattern = '/^' . preg_quote($snapshot->service, '/') . '-[0-9]{4}-[0-9]{2}-[0-9]{2}\.json$/D';
            $exports = array_filter($files, static fn (string $file): bool => preg_match($pattern, $file) === 1 && is_file($dir . '/' . $file));
            foreach (array_slice($exports, (int) $retain) as $file) {
                if (!unlink($dir . '/' . $file)) {
                    $io->error(sprintf('Не удалось удалить старую выгрузку %s', $file));

                    return Command::FAILURE;
                }
            }
        }

        return Command::SUCCESS;
    }
}
