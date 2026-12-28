<?php
$help = require BASE_PATH . '/config/aide.php';
[$intro, $steps] = $help[$page . '/' . $action] ?? ($action === 'index' ? $help[$page] ?? ['', []] : ['', $help[$page][1] ?? []]);
$selling = $page === 'ventes' && $action === 'create';
$tab = static fn (string $target, string $label, string $iconName, bool $current): string => '<a href="' . h($target) . '"' . ($current ? ' aria-current="page"' : '') . '>' . icon($iconName) . '<span>' . h($label) . '</span></a>';
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="robots" content="noindex, nofollow">
  <title><?= h($pageTitle) ?> – Gestion Pharmacie</title>
  <link rel="icon" href="<?= h(asset('favicon.svg')) ?>" type="image/svg+xml">
  <link rel="preload" href="assets/fonts/atkinson-latin.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= h(asset('css/app.css')) ?>">
  <script src="<?= h(asset('js/theme.js')) ?>"></script>
  <script src="<?= h(asset('js/app.js')) ?>" defer></script>
</head>
<body<?= $selling ? ' class="selling"' : '' ?>>
  <a class="skip" href="#contenu">Aller au contenu</a>
  <nav class="nav" id="menu" aria-label="Menu principal">
    <a class="brand" href="<?= h(url('dashboard')) ?>"><img src="<?= h(asset('favicon.svg')) ?>" alt="" width="34" height="34"><span>Gestion Pharmacie</span></a>
    <?php if ($user->can('ventes.creer')): ?><a class="btn btn-primary nav-sell" href="<?= h(url('ventes', ['action' => 'create'])) ?>" title="Vendre"><?= icon('bag-plus') ?><span>Vendre</span></a><?php endif ?>
    <div class="nav-scroll"><?= App\Core\View::partial('composants/menu', ['user' => $user, 'page' => $page]) ?></div>
    <button class="nav-fold" type="button" data-nav-toggle aria-controls="menu"><?= icon('layout-sidebar') ?><span>Réduire le menu</span></button>
  </nav>
  <div class="shell">
    <header class="bar">
      <?php if ($selling): ?><a class="btn btn-quiet bar-back" href="<?= h(url('dashboard')) ?>"><?= icon('arrow-left') ?><span>Accueil</span></a><?php endif ?>
      <div class="bar-title"><h1><?= h($pageTitle) ?></h1><?php if ($intro !== ''): ?><p><?= h($intro) ?></p><?php endif ?></div>
      <?php if ($steps !== []): ?><button class="btn btn-quiet bar-help" type="button" data-open="aide"><?= icon('question-circle') ?><span>Aide</span></button><?php endif ?>
      <details class="menu"><summary class="btn btn-quiet bar-user" aria-label="Mon compte : <?= h($user->nom) ?>"><?= icon('person-circle') ?><span><?= h($user->nom) ?></span></summary>
        <div class="menu-list"><p><strong><?= h($user->nom) ?></strong><br><span class="muted"><?= h($user->roleNom) ?></span></p>
          <a href="<?= h(url('compte')) ?>"><?= icon('key') ?>Changer mon mot de passe</a>
          <button type="button" data-theme-toggle><?= icon('moon') ?>Affichage clair ou sombre</button>
          <form method="post" action="<?= h(url('deconnexion')) ?>"><?= csrfField() ?><button><?= icon('box-arrow-right') ?>Se déconnecter</button></form></div></details>
    </header>
    <main id="contenu" class="stack"><?= $content ?></main>
  </div>
  <nav class="tabs" aria-label="Raccourcis">
    <?= $tab(url('dashboard'), 'Accueil', 'house-door', $page === 'dashboard') ?>
    <?php if ($user->can('ventes.voir')): ?><?= $tab(url('ventes'), 'Ventes', 'receipt', $page === 'ventes' && !$selling) ?><?php endif ?>
    <?php if ($user->can('ventes.creer')): ?><a class="tab-sell" href="<?= h(url('ventes', ['action' => 'create'])) ?>"<?= $selling ? ' aria-current="page"' : '' ?>><?= icon('bag-plus') ?><span>Vendre</span></a><?php endif ?>
    <?php if ($user->can('medicaments.voir')): ?><?= $tab(url('medicaments'), 'Stock', 'capsule', $page === 'medicaments') ?><?php endif ?>
    <button type="button" data-drawer aria-controls="menu" aria-expanded="false"><?= icon('list') ?><span>Menu</span></button>
  </nav>
  <?= App\Core\View::partial('composants/toasts') ?>
  <?php if ($steps !== []): ?><dialog id="aide" aria-labelledby="aide-titre"><div class="inner"><h2 id="aide-titre">Comment faire ?</h2>
    <?php if (count($steps) === 1): ?><p><?= h($steps[0]) ?></p><?php else: ?><ul class="tips"><?php foreach ($steps as $step): ?><li><?= icon('check-lg') ?><span><?= h($step) ?></span></li><?php endforeach ?></ul><?php endif ?>
    <div class="form-actions"><button class="btn btn-primary" type="button" data-close>J'ai compris</button></div></div></dialog><?php endif ?>
  <dialog id="confirm" aria-labelledby="confirm-titre"><div class="inner"><h2 id="confirm-titre">Êtes-vous sûr ?</h2><p data-text></p><div class="form-actions"><button class="btn" type="button" data-close>Ne rien faire</button><button class="btn btn-danger" type="button" data-yes>Confirmer</button></div></div></dialog>
</body>
</html>
