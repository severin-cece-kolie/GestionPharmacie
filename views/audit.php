<?php use App\Core\View;
$verbs = ['creation' => 'ajout', 'modification' => 'modification', 'suppression' => 'suppression', 'annulation' => 'annulation', 'encaissement' => 'paiement reçu', 'retour' => 'article repris',
    'ajustement' => 'correction', 'succes' => 'réussie', 'echec' => 'refusée', 'mot_de_passe' => 'mot de passe changé', 'permissions' => 'droits modifiés', 'export' => 'export', 'refuse' => 'refusé', 'administrateur_cli' => 'administrateur créé'];
$nouns = ['achat' => 'livraison', 'utilisateur' => 'compte', 'acces' => 'accès', 'deconnexion' => 'déconnexion', 'medicament' => 'médicament', 'depense' => 'dépense', 'employe' => 'employé', 'categorie' => 'catégorie', 'parametres' => 'réglages', 'role' => 'rôle'];
$readable = static function (string $action) use ($verbs, $nouns): string {
    [$noun, $verb] = explode('.', $action) + [1 => ''];
    return ucfirst(($nouns[$noun] ?? $noun) . ($verb === '' ? '' : ' : ' . ($verbs[$verb] ?? $verb)));
} ?>
<section class="panel"><form class="filters" method="get"><input type="hidden" name="page" value="audit"><label class="grow">Action ou identifiant<input type="search" name="q" value="<?= h($keyword) ?>" placeholder="vente, livraison, stock, connexion…"></label><button class="btn"><?= icon('search') ?>Rechercher</button></form>
<?php if ($list['items'] === []): ?><?= View::partial('composants/vide', ['title' => 'Aucune trace', 'iconName' => 'journal-text']) ?><?php else: ?>
<div class="table-wrap"><table class="cards"><thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Élément</th><th>Détail</th><th>Adresse IP</th></tr></thead>
<tbody><?php foreach ($list['items'] as $row): ?><tr><td class="nowrap"><?= h(formatDateTimeValue($row['cree_le'])) ?></td><td><?= h($row['utilisateur'] ?? $row['identifiant'] ?? '–') ?></td><td title="<?= h($row['action']) ?>"><?= h($readable($row['action'])) ?></td><td class="nowrap"><?= h(trim(($nouns[$row['entite'] ?? ''] ?? $row['entite'] ?? '–') . ' ' . ($row['entite_id'] ?? ''))) ?></td><td><?= $row['details'] === null ? '–' : '<details><summary>Voir</summary><pre class="json">' . h(json_encode(json_decode($row['details']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . '</pre></details>' ?></td><td><?= h($row['ip']) ?></td></tr><?php endforeach ?></tbody></table></div>
<?= View::partial('composants/pagination', ['list' => $list]) ?><?php endif ?></section>
