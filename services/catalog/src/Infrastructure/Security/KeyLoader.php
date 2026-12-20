<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

/**
 * Берёт PEM-ключ из переменной окружения напрямую или, если она пуста, из файла по пути.
 * Env с PEM удобен для секретов Kubernetes, путь к файлу — для монтирования в Compose.
 */
final class KeyLoader
{
    public static function load(string $inline, string $file): string
    {
        $inline = trim($inline);
        if ($inline !== '') {
            return $inline;
        }

        if ($file !== '' && is_file($file)) {
            return trim((string) file_get_contents($file));
        }

        return '';
    }
}
