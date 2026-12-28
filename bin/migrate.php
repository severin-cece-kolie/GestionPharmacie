<?php

declare(strict_types=1);

/**
 * Applique les migrations manquantes, dans l'ordre, chacune dans une transaction.
 *   php bin/migrate.php            applique
 *   php bin/migrate.php --etat     affiche sans rien modifier
 */

use App\Core\Clock;
use App\Core\Db;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';

try {
    $db = Db::connect(true);
    $exists = $db->value("SELECT OBJECT_ID('dbo.migrations', 'U')") !== null;
    $done = $exists ? array_column($db->all('SELECT nom FROM migrations'), 'nom') : [];
    $files = glob(BASE_PATH . '/database/migrations/*.sql');
    sort($files);
    if (in_array('--etat', $argv, true)) {
        foreach ($files as $file) {
            echo (in_array(basename($file), $done, true) ? '[appliquée]  ' : '[à faire]    ') . basename($file) . PHP_EOL;
        }
        exit(0);
    }
    if (!$exists) {
        $db->pdo()->exec('CREATE TABLE migrations (nom VARCHAR(120) NOT NULL PRIMARY KEY, appliquee_le DATETIME2(0) NOT NULL)');
    }
    $count = 0;
    foreach ($files as $file) {
        $name = basename($file);
        if (in_array($name, $done, true)) {
            continue;
        }
        $db->pdo()->beginTransaction();
        $db->pdo()->exec('SET XACT_ABORT ON');
        foreach (preg_split('/^\s*GO\s*$/mi', file_get_contents($file)) as $batch) {
            if (trim($batch) !== '') {
                $statement = $db->pdo()->query($batch);
                // Une erreur dans une instruction suivante du lot n'apparait qu'en parcourant tous les resultats.
                while ($statement->nextRowset()) {
                }
            }
        }
        $db->run('INSERT INTO migrations (nom, appliquee_le) VALUES (?, ?)', [$name, Clock::now()]);
        $db->pdo()->commit();
        echo "Appliquée : {$name}" . PHP_EOL;
        $count++;
    }
    echo $count === 0 ? 'La base est déjà à jour.' . PHP_EOL : "Terminé : {$count} migration(s)." . PHP_EOL;
} catch (Throwable $exception) {
    if (isset($db) && $db->pdo()->inTransaction()) {
        $db->pdo()->rollBack();
    }
    fwrite(STDERR, 'Échec, rien n\'a été modifié par la migration' . (isset($name) ? " {$name}" : '') . ' : ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
