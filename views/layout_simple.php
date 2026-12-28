<!doctype html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="robots" content="noindex, nofollow">
  <title><?= h($pageTitle) ?> – Gestion Pharmacie</title>
  <link rel="icon" href="<?= h(asset('favicon.svg')) ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= h(asset('css/app.css')) ?>">
  <script src="<?= h(asset('js/theme.js')) ?>"></script>
  <script src="<?= h(asset('js/app.js')) ?>" defer></script>
</head>
<body class="simple"><main><p class="sign"><img src="<?= h(asset('favicon.svg')) ?>" alt="" width="40" height="40">Gestion Pharmacie</p><?= $content ?></main></body>
</html>
