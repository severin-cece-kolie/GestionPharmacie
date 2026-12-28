<!doctype html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($pageTitle) ?> – Gestion Pharmacie</title>
  <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="<?= h(asset('css/app.css')) ?>">
  <script src="<?= h(asset('js/theme.js')) ?>"></script>
  <script src="<?= h(asset('js/app.js')) ?>" defer></script>
</head>
<body>
  <a class="skip" href="#contenu">Aller au contenu</a>
  <nav class="nav" id="menu" aria-label="Menu principal">
    <a class="brand" href="<?= h(url('dashboard')) ?>"><img src="assets/favicon.svg" alt=""><span>Gestion Pharmacie</span></a>
    <div class="nav-scroll"><?= App\Core\View::partial('composants/menu', ['user' => $user, 'page' => $page]) ?></div>
  </nav>
  <div class="shell">
    <header class="bar">
      <button class="btn btn-icon" type="button" data-nav-toggle aria-controls="menu" aria-label="Afficher ou réduire le menu"><?= icon('layout-sidebar') ?></button>
      <h1><?= h($pageTitle) ?></h1>
      <?php if ($user->can('ventes.creer') && !($page === 'ventes' && $action === 'create')): ?>
      <a class="btn btn-primary" href="<?= h(url('ventes', ['action' => 'create'])) ?>"><?= icon('plus-lg') ?><span>Vendre</span></a>
      <?php endif ?>
      <button class="btn btn-icon" type="button" data-theme-toggle aria-label="Changer de thème clair ou sombre"><?= icon('moon') ?></button>
      <a class="btn btn-icon" href="<?= h(url('compte')) ?>" aria-label="Mon compte : <?= h($user->nom) ?>" title="<?= h($user->nom . ', ' . $user->roleNom) ?>"><?= icon('person-circle') ?></a>
      <form method="post" action="<?= h(url('deconnexion')) ?>"><?= csrfField() ?><button class="btn btn-icon" aria-label="Se déconnecter" title="Se déconnecter"><?= icon('box-arrow-right') ?></button></form>
    </header>
    <main id="contenu" class="stack"><?= $content ?></main>
  </div>
  <?= App\Core\View::partial('composants/toasts') ?>
  <dialog id="confirm" aria-labelledby="confirm-titre"><div class="inner"><h2 id="confirm-titre">Confirmer l'action</h2><p data-text></p><div class="form-actions"><button class="btn" type="button" data-close>Ne rien faire</button><button class="btn btn-danger" type="button" data-yes>Confirmer</button></div></div></dialog>
</body>
</html>
