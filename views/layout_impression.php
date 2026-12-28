<!doctype html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($pageTitle) ?></title>
  <link rel="icon" href="<?= h(asset('favicon.svg')) ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= h(asset('css/app.css')) ?>">
  <script src="<?= h(asset('js/app.js')) ?>" defer></script>
</head>
<body><main><?= $content ?></main></body>
</html>
