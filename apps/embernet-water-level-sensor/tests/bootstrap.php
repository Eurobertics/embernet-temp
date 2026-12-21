<?php

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

if (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
}

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}

if (($_SERVER['APP_ENV'] ?? $_ENV['APP_ENV'] ?? null) === 'test') {
    $testDbPath = dirname(__DIR__) . '/var/test.db';

    // Alte Test-DB einfach löschen
    if (file_exists($testDbPath)) {
        unlink($testDbPath);
    }

    // Migrations ausführen - erstellt DB automatisch
    passthru(sprintf(
        'php "%s/bin/console" doctrine:migrations:migrate --no-interaction --env=test --quiet',
        dirname(__DIR__)
    ));
}
