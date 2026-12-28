<?php $icons = ['success' => 'check-circle', 'warning' => 'exclamation-triangle', 'danger' => 'x-circle'] ?>
<div class="toasts" role="status">
  <?php foreach (App\Core\Session::takeFlash() as $flash): ?>
  <div class="toast toast-<?= h($flash['type']) ?>"><?= icon($icons[$flash['type']] ?? 'check-circle') ?><p><?= h($flash['message']) ?></p><button type="button" aria-label="Fermer"><?= icon('x-lg') ?></button></div>
  <?php endforeach ?>
</div>
