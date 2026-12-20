<?php

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__) . '/vendor/autoload.php';

// Одноразовая пара ключей RS256 для тестов: генерируется в var/jwt (не коммитится),
// чтобы приватный ключ не лежал в репозитории. Пути настроены в .env.test.
ensureTestJwtKeys(dirname(__DIR__) . '/var/jwt');

if (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__) . '/.env');
}

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}

/**
 * Создаёт пару ключей RS256, если её ещё нет: приватный для подписи токенов в тестах, публичный для проверки.
 */
function ensureTestJwtKeys(string $dir): void
{
    $privatePath = $dir . '/private.pem';
    $publicPath = $dir . '/public.pem';
    if (is_file($privatePath) && is_file($publicPath)) {
        return;
    }

    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    if ($key === false) {
        throw new RuntimeException('Не удалось сгенерировать тестовую пару ключей RS256');
    }

    openssl_pkey_export($key, $privatePem);
    file_put_contents($privatePath, $privatePem);
    file_put_contents($publicPath, openssl_pkey_get_details($key)['key']);
}
