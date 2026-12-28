<?php

declare(strict_types=1);

/**
 * Cree un administrateur, ou reinitialise son mot de passe s'il existe deja.
 *   php bin/create-admin.php identifiant "Nom complet"
 */

use App\Core\Container;
use App\Core\Db;
use App\Models\Utilisateur;
use App\Services\Audit;
use App\Services\AuthService;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';

$identifiant = mb_strtolower($argv[1] ?? '');
$nom = trim($argv[2] ?? '');
if (!preg_match('/^[a-z0-9][a-z0-9._-]{2,59}$/', $identifiant) || $nom === '') {
    fwrite(STDERR, 'Usage : php bin/create-admin.php identifiant "Nom complet"' . PHP_EOL);
    exit(1);
}

$hidden = PHP_OS_FAMILY !== 'Windows' && stream_isatty(STDIN);
fwrite(STDERR, 'Mot de passe (' . AuthService::MIN_LENGTH . ' caractères au minimum) : ');
$hidden && shell_exec('stty -echo');
$password = rtrim((string) fgets(STDIN), "\r\n");
$hidden && shell_exec('stty echo');
fwrite(STDERR, PHP_EOL);

try {
    AuthService::checkStrength($password, $identifiant);
    $container = new Container('cli');
    $db = $container->get(Db::class);
    $db->transaction(function () use ($container, $db, $identifiant, $nom, $password): void {
        $users = $container->get(Utilisateur::class);
        $data = [
            'nom' => $nom,
            'mot_de_passe' => AuthService::hash($password),
            'role_id' => (int) $db->value("SELECT id FROM roles WHERE code = 'administrateur'"),
            'actif' => true,
            'doit_changer_mdp' => false,
        ];
        $existing = $users->findByLogin($identifiant);
        if ($existing === null) {
            $id = $users->create($data + ['identifiant' => $identifiant]);
        } else {
            $id = (int) $existing['id'];
            $users->update($id, $data + ['version_session' => (int) $existing['version_session'] + 1]);
            $db->run('DELETE FROM tentatives_connexion WHERE identifiant = ?', [$identifiant]);
        }
        $container->get(Audit::class)->log('utilisateur.administrateur_cli', 'utilisateur', $id, [], $identifiant);
    });
    echo "Administrateur « {$identifiant} » prêt." . PHP_EOL;
} catch (Throwable $exception) {
    fwrite(STDERR, 'Échec : ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
