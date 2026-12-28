<?php use App\Core\View;
$blocks = [
    ['Lots périmés, à retirer du stock', $expired, 'p', 'danger', 'Aucun lot périmé en stock'],
    ["Lots qui périment sous {$days} jours", $soon, 'p2', 'warning', 'Aucun lot ne périme bientôt'],
]; ?>
<div class="cols">
<?php foreach ($blocks as [$title, $list, $param, $tone, $none]): ?>
<section class="panel c6"><div class="panel-head"><h2><?= h($title) ?></h2></div>
  <?php if ($list['items'] === []): ?><?= View::partial('composants/vide', ['title' => $none, 'iconName' => 'check-circle']) ?><?php else: ?>
  <div class="table-wrap"><table class="cards"><thead><tr><th>Médicament</th><th>Lot</th><th>Péremption</th><th class="right">Quantité</th><th></th></tr></thead>
  <tbody><?php foreach ($list['items'] as $lot): ?><tr><td><strong><?= h($lot['medicament']) ?></strong></td><td class="lot"><?= h($lot['numero_lot']) ?></td><td><?= badge(formatDateValue($lot['date_expiration']), $tone) ?></td><td class="right"><?= h($lot['quantite']) ?></td>
    <td class="right"><?php if ($tone === 'danger' && $user->can('stocks.ajuster')): ?><a class="btn" href="<?= h(url('stocks', ['action' => 'ajuster', 'id' => $lot['id'], 'type' => 'peremption'])) ?>">Retirer</a><?php endif ?></td></tr><?php endforeach ?></tbody></table></div>
  <?= View::partial('composants/pagination', ['list' => $list, 'param' => $param]) ?><?php endif ?>
</section>
<?php endforeach ?>
</div>
