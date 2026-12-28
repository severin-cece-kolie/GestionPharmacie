<?php
/** @var App\Core\User $user */
$menu = [
    '' => [['dashboard', 'Tableau de bord', 'grid-1x2', null]],
    'Comptoir' => [
        ['ventes', 'Ventes', 'receipt', 'ventes.voir'],
        ['clients', 'Clients', 'people', 'clients.voir'],
    ],
    'Officine' => [
        ['medicaments', 'Médicaments', 'capsule', 'medicaments.voir'],
        ['categories', 'Catégories', 'tags', 'categories.gerer'],
        ['stocks', 'Stock par lot', 'box-seam', 'stocks.voir'],
        ['produits_expires', 'Péremptions', 'calendar-x', 'medicaments.voir'],
        ['achats', 'Achats', 'box-arrow-in-down', 'achats.voir'],
        ['fournisseurs', 'Fournisseurs', 'truck', 'fournisseurs.voir'],
    ],
    'Gestion' => [
        ['statistiques', 'Rapports', 'bar-chart', 'rapports.voir'],
        ['depenses', 'Dépenses', 'wallet2', 'depenses.voir'],
        ['employes', 'Employés', 'person-badge', 'employes.voir'],
    ],
    'Administration' => [
        ['utilisateurs', 'Utilisateurs', 'person-gear', 'utilisateurs.gerer'],
        ['audit', "Journal d'audit", 'journal-text', 'audit.voir'],
        ['parametres', 'Paramètres', 'gear', 'parametres.gerer'],
    ],
];
foreach ($menu as $heading => $links):
    $links = array_filter($links, static fn (array $l): bool => $l[3] === null || $user->can($l[3]));
    if ($links === []) {
        continue;
    }
    if ($heading !== ''): ?><h2><?= h($heading) ?></h2><?php endif ?>
<ul>
  <?php foreach ($links as [$target, $label, $iconName]): ?>
  <li><a href="<?= h(url($target)) ?>" title="<?= h($label) ?>"<?= $page === $target ? ' aria-current="page"' : '' ?>><?= icon($iconName) ?><span><?= h($label) ?></span></a></li>
  <?php endforeach ?>
</ul>
<?php endforeach ?>
