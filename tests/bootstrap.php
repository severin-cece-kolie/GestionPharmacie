<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

/*
 * Les tests recreent leur propre base. Garde-fou : son nom doit finir par « _test »,
 * pour ne jamais effacer une vraie base.
 */
$database = getenv('TEST_DB_DATABASE') ?: 'GestionPharmacie_test';
if (!str_ends_with($database, '_test')) {
    fwrite(STDERR, "TEST_DB_DATABASE doit se terminer par « _test ».\n");
    exit(1);
}
foreach ([
    'DB_SERVER' => getenv('TEST_DB_SERVER') ?: '',
    'DB_DATABASE' => $database,
    'DB_USERNAME' => getenv('TEST_DB_USERNAME') ?: '',
    'DB_PASSWORD' => getenv('TEST_DB_PASSWORD') ?: '',
    'DB_MIGRATION_USERNAME' => '',
    'DB_TRUST_SERVER_CERTIFICATE' => 'true',
    'APP_DEBUG' => 'false',
    'APP_HTTPS' => 'false',
] as $key => $value) {
    putenv("{$key}={$value}");
}
require __DIR__ . '/../app/bootstrap.php';
