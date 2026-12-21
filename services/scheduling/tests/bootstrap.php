<?php

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__) . '/vendor/autoload.php';

if (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__) . '/.env');
}

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}

// Одноразовая пара ключей RS256 для тестов: тесты подписывают токены приватным ключом,
// приложение проверяет их публичным (JWT_PUBLIC_KEY_FILE в .env.test). Ключи не коммитятся.
ensureTestJwtKeys(dirname(__DIR__) . '/var/jwt');

function ensureTestJwtKeys(string $dir): void
{
    if (is_file($dir . '/private.pem') && is_file($dir . '/public.pem')) {
        return;
    }

    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    $key = openssl_pkey_new([
        'private_key_bits' => 2048,
        'private_key_type' => \OPENSSL_KEYTYPE_RSA,
    ]);
    if ($key === false) {
        throw new RuntimeException('Не удалось сгенерировать тестовый ключ RSA');
    }

    openssl_pkey_export($key, $privateKey);
    $publicKey = openssl_pkey_get_details($key)['key'];

    file_put_contents($dir . '/private.pem', $privateKey);
    file_put_contents($dir . '/public.pem', $publicKey);
}
