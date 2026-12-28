<?php

declare(strict_types=1);

/**
 * Espace en ligne (consultation a distance).
 *   php bin/en-ligne.php configurer https://mon-site.netlify.app
 *   php bin/en-ligne.php apercu      montre ce qui serait envoye, sans rien envoyer
 *   php bin/en-ligne.php envoyer     envoie s'il y a du nouveau (lance par la tache planifiee)
 */

use App\Core\Container;
use App\Services\EnLigne;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';

$configFile = BASE_PATH . '/storage/en-ligne.json';
$stateFile = BASE_PATH . '/storage/en-ligne-etat.json';
$read = static fn (string $file): array => is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
$say = static function (string $message, bool $keep = true): void {
    echo $message . PHP_EOL;
    if ($keep) {
        $file = BASE_PATH . '/storage/logs/en-ligne.log';
        @file_put_contents($file, date('Y-m-d H:i:s ') . $message . PHP_EOL, is_file($file) && filesize($file) > 200000 ? 0 : FILE_APPEND);
    }
};

try {
    foreach (['curl', 'openssl', 'zlib'] as $extension) {
        if (!extension_loaded($extension)) {
            throw new RuntimeException("Activez l'extension PHP « {$extension} » dans php.ini (retirez le « ; » devant extension={$extension}).");
        }
    }
    $command = $argv[1] ?? '';
    if ($command === 'configurer') {
        $ask = static function (string $question): string {
            fwrite(STDERR, $question);
            return rtrim((string) fgets(STDIN), "\r\n");
        };
        $password = $ask('Mot de passe de consultation (' . EnLigne::MIN_LENGTH . ' caractères au minimum) : ');
        if ($ask('Encore une fois : ') !== $password) {
            throw new RuntimeException('Les deux mots de passe sont différents. Recommencez.');
        }
        $config = EnLigne::configure($argv[2] ?? '', $password);
        // Meme site : le jeton est garde, le site n'a pas besoin d'etre modifie.
        $previous = $read($configFile);
        $same = ($previous['url'] ?? '') === $config['url'] && ($previous['jeton'] ?? '') !== '';
        if ($same) {
            $config['jeton'] = $previous['jeton'];
        }
        if (file_put_contents($configFile, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) === false) {
            throw new RuntimeException('Impossible d\'écrire dans le dossier storage.');
        }
        @chmod($configFile, 0600);
        @unlink($stateFile);
        if ($same) {
            echo PHP_EOL . 'Mot de passe changé. Lancez maintenant : php bin/en-ligne.php envoyer' . PHP_EOL;
            exit(0);
        }
        echo PHP_EOL . 'Liaison prête. Empreinte à inscrire sur le site (ce n\'est pas un secret) :' . PHP_EOL . EnLigne::fingerprint($config) . PHP_EOL;
        exit(0);
    }
    if (!in_array($command, ['apercu', 'envoyer'], true)) {
        fwrite(STDERR, 'Usage : php bin/en-ligne.php configurer ADRESSE | apercu | envoyer' . PHP_EOL);
        exit(1);
    }
    $config = $read($configFile);
    if ($command === 'envoyer' && $config === []) {
        throw new RuntimeException('Espace en ligne non configuré : lancez d\'abord « configurer ».');
    }
    $summary = (new Container('cli'))->get(EnLigne::class)->summary();
    if ($command === 'apercu') {
        echo json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
        exit(0);
    }
    $digest = hash('sha256', json_encode($summary, JSON_THROW_ON_ERROR));
    if (!EnLigne::mustSend($digest, $read($stateFile), time())) {
        $say('Rien de nouveau : aucun envoi.', false);
        exit(0);
    }
    $answer = EnLigne::send(EnLigne::encrypt($summary, $config), $config);
    if ($answer['code'] === 204) {
        file_put_contents($stateFile, json_encode(['empreinte' => $digest, 'envoye' => time()]));
        $say('Envoyé : ' . number_format($answer['octets'] / 1024, 1, ',', ' ') . ' Ko.');
        exit(0);
    }
    if ($answer['code'] === 0) {
        $say('Pas de connexion : nouvel essai au prochain passage. (' . $answer['erreur'] . ')');
        exit(0);
    }
    throw new RuntimeException($answer['code'] === 401
        ? 'Le site refuse ce PC : l\'empreinte inscrite sur le site n\'est pas la bonne.'
        : 'Le site a répondu ' . $answer['code'] . ' : nouvel essai au prochain passage.');
} catch (Throwable $exception) {
    $say('Erreur : ' . $exception->getMessage());
    exit(1);
}
