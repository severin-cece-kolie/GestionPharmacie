<?php
/** @var array{total:int,page:int,pages:int} $list */
$param ??= 'p';
$link = static fn (int $n): string => 'index.php?' . http_build_query([$param => $n] + array_filter($_GET, is_scalar(...)));
?>
<div class="pager">
  <span><?= h(formatNumber($list['total'])) ?> résultat<?= $list['total'] > 1 ? 's' : '' ?></span>
  <?php if ($list['pages'] > 1): ?>
  <nav class="row-actions" aria-label="Pagination">
    <?php if ($list['page'] > 1): ?><a class="btn" href="<?= h($link($list['page'] - 1)) ?>"><?= icon('chevron-left') ?>Précédent</a><?php endif ?>
    <span class="nowrap">Page <?= h($list['page']) ?> sur <?= h($list['pages']) ?></span>
    <?php if ($list['page'] < $list['pages']): ?><a class="btn" href="<?= h($link($list['page'] + 1)) ?>">Suivant<?= icon('chevron-right') ?></a><?php endif ?>
  </nav>
  <?php endif ?>
</div>
