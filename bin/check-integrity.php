<?php

declare(strict_types=1);

/** Controle de coherence, en lecture seule. Code de sortie 1 si une anomalie est trouvee. */

use App\Core\Db;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';

$checks = [
    'Stock du médicament différent de la somme de ses lots' =>
        'SELECT m.id, m.nom, m.quantite AS fiche, ISNULL(SUM(l.quantite), 0) AS lots FROM medicaments m LEFT JOIN lots l ON l.medicament_id = m.id
         GROUP BY m.id, m.nom, m.quantite HAVING m.quantite <> ISNULL(SUM(l.quantite), 0)',
    'Lot différent de la somme de ses mouvements' =>
        'SELECT l.id, l.numero_lot, l.quantite, ISNULL(SUM(v.quantite), 0) AS mouvements FROM lots l LEFT JOIN mouvements_stock v ON v.lot_id = l.id
         GROUP BY l.id, l.numero_lot, l.quantite HAVING l.quantite <> ISNULL(SUM(v.quantite), 0)',
    'Montant payé différent de la somme des paiements' =>
        'SELECT v.id, v.montant_paye, ISNULL(SUM(p.montant), 0) AS paiements FROM ventes v LEFT JOIN paiements p ON p.vente_id = v.id
         GROUP BY v.id, v.montant_paye HAVING v.montant_paye <> ISNULL(SUM(p.montant), 0)',
    "Vente payée au-delà de son total (défaut d'encaissement simultané de l'ancienne version)" =>
        "SELECT id, total_net, montant_paye FROM vue_ventes WHERE statut = 'validee' AND montant_paye > total_net",
    'Vente sans aucune ligne' =>
        'SELECT v.id FROM ventes v WHERE NOT EXISTS (SELECT 1 FROM vente_medicaments WHERE vente_id = v.id)',
];

try {
    $db = Db::connect();
    $failures = 0;
    foreach ($checks as $label => $sql) {
        $rows = $db->all($sql);
        echo ($rows === [] ? '[OK]       ' : '[ANOMALIE] ') . $label . PHP_EOL;
        foreach ($rows as $row) {
            echo '             ' . json_encode($row, JSON_UNESCAPED_UNICODE) . PHP_EOL;
        }
        $failures += count($rows);
    }
    exit($failures === 0 ? 0 : 1);
} catch (Throwable $exception) {
    fwrite(STDERR, 'Contrôle impossible : ' . $exception->getMessage() . PHP_EOL);
    exit(2);
}
