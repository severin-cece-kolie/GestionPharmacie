<?php
/** @var App\Core\User $user */
$groups = [
    '' => [
        ['dashboard', 'Accueil', 'house-door', null],
        ['ventes', 'Ventes', 'receipt', 'ventes.voir'],
        ['medicaments', 'Médicaments', 'capsule', 'medicaments.voir'],
        ['produits_expires', 'Péremptions', 'calendar-x', 'medicaments.voir'],
        ['achats', 'Livraisons', 'truck', 'achats.voir'],
        ['clients', 'Clients', 'people', 'clients.voir'],
    ],
    'Suivi' => [
        ['statistiques', 'Rapports', 'bar-chart', 'rapports.voir'],
        ['depenses', 'Dépenses', 'wallet2', 'depenses.voir'],
        ['stocks', 'Stock par lot', 'box-seam', 'stocks.voir'],
    ],
    'Réglages' => [
        ['categories', 'Catégories', 'tags', 'categories.gerer'],
        ['fournisseurs', 'Fournisseurs', 'person-badge', 'fournisseurs.voir'],
        ['employes', 'Employés', 'people', 'employes.voir'],
        ['utilisateurs', 'Comptes', 'person-gear', 'utilisateurs.gerer'],
        ['audit', 'Historique des actions', 'journal-text', 'audit.voir'],
        ['parametres', 'Ma pharmacie', 'gear', 'parametres.gerer'],
    ],
];
foreach ($groups as $heading => $links):
    $links = array_filter($links, static fn (array $l): bool => $l[3] === null || $user->can($l[3]));
    if ($links === []) {
        continue;
    }
    if ($heading !== ''): ?><details<?= in_array($page, array_column($links, 0), true) ? ' open' : '' ?>><summary><span><?= h($heading) ?></span><?= icon('chevron-down') ?></summary><?php endif ?>
<ul>
  <?php foreach ($links as [$target, $label, $iconName]): ?>
  <li><a href="<?= h(url($target)) ?>" title="<?= h($label) ?>"<?= $page === $target ? ' aria-current="page"' : '' ?>><?= icon($iconName) ?><span><?= h($label) ?></span></a></li>
  <?php endforeach ?>
</ul>
<?php if ($heading !== ''): ?></details><?php endif ?>
<?php endforeach ?>
