<?php use App\Core\View;
$add = $user->can($meta['manage']) ? '<a class="btn btn-primary" href="' . h(url($meta['page'], ['action' => 'create'])) . '">' . icon('plus-lg') . h($meta['add']) . '</a>' : ''; ?>
<section class="panel">
  <form class="filters" method="get"><input type="hidden" name="page" value="<?= h($meta['page']) ?>">
    <label class="grow"><?= h($meta['search']) ?><input type="search" name="q" value="<?= h($keyword) ?>"></label>
    <button class="btn"><?= icon('search') ?>Rechercher</button><?= $add ?>
  </form>
  <?php if ($list['items'] === []): ?>
  <?= $keyword !== '' ? View::partial('composants/vide', ['title' => 'Aucun résultat', 'text' => 'Essayez avec un autre mot.', 'iconName' => 'search']) : View::partial('composants/vide', ['title' => 'La liste est vide', 'text' => $meta['empty'], 'iconName' => $meta['icon']]) ?>
  <?php else: ?>
  <div class="table-wrap"><table class="cards">
    <thead><tr><?php foreach (array_keys($columns) as $title): ?><th><?= h($title) ?></th><?php endforeach ?><th><span class="sr-only"></span></th></tr></thead>
    <tbody><?php foreach ($list['items'] as $row): ?><tr>
      <?php foreach ($columns as $cell): ?><td><?= $cell($row) ?></td><?php endforeach ?>
      <td><div class="row-actions">
        <?php if ($user->can($meta['manage'])): ?><a class="btn btn-icon" href="<?= h(url($meta['page'], ['action' => 'edit', 'id' => $row['id']])) ?>" aria-label="Modifier <?= h($row['nom']) ?>" title="Modifier"><?= icon('pencil-square') ?></a><?php endif ?>
        <?php if ($user->can($meta['delete'])): ?><form method="post" action="<?= h(url($meta['page'], ['action' => 'delete', 'id' => $row['id']])) ?>" data-confirm="Supprimer « <?= h($row['nom']) ?> » ?" data-confirm-label="Supprimer"><?= csrfField() ?><button class="btn btn-icon danger" aria-label="Supprimer <?= h($row['nom']) ?>" title="Supprimer"><?= icon('trash') ?></button></form><?php endif ?>
      </div></td></tr><?php endforeach ?></tbody>
  </table></div>
  <?= View::partial('composants/pagination', ['list' => $list]) ?>
  <?php endif ?>
</section>
