<?php if ($user === null): ?><h1><?= h($pageTitle) ?></h1><?php endif ?>
<div class="notice notice-danger"><?= icon('exclamation-triangle') ?><p><?= h($message) ?></p></div>
<?php if ($detail !== null): ?><pre class="json"><?= h($detail) ?></pre><?php endif ?>
<?php if ($user !== null): ?><p><a class="btn" href="<?= h(url('dashboard')) ?>">Revenir au tableau de bord</a></p><?php endif ?>
