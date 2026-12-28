<?php
/** @var array{total:int,page:int,pages:int} $list */
$param ??= 'p';
$link = static fn (int $n): string => 'index.php?' . http_build_query([$param => $n] + array_filter($_GET, is_scalar(...)));
?>
<div class="pager">
  <span><?= h(formatNumber($list['total'])) ?> résultat<?= $list['total'] > 1 ? 's' : '' ?></span>
  <?php if ($list['pages'] > 1): ?>
  <nav class="row-actions" aria-label="Pagination">
    <?php if ($list['page'] > 1): ?><a class="btn btn-icon" href="<?= h($link($list['page'] - 1)) ?>" aria-label="Page précédente"><?= icon('chevron-left') ?></a><?php endif ?>
    <span class="btn btn-icon nowrap"><?= h($list['page']) ?>/<?= h($list['pages']) ?></span>
    <?php if ($list['page'] < $list['pages']): ?><a class="btn btn-icon" href="<?= h($link($list['page'] + 1)) ?>" aria-label="Page suivante"><?= icon('chevron-right') ?></a><?php endif ?>
  </nav>
  <?php endif ?>
</div>
