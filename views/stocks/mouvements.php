<?php use App\Core\View; use App\Models\Lot ?>
<section class="panel">
  <form class="filters" method="get"><input type="hidden" name="page" value="stocks"><input type="hidden" name="action" value="mouvements">
    <?php foreach (['medicament', 'lot'] as $key): if ($filters[$key]): ?><input type="hidden" name="<?= $key ?>" value="<?= h($filters[$key]) ?>"><?php endif; endforeach ?>
    <label>Type<select name="type"><option value="">Tous</option><?php foreach (Lot::MOUVEMENTS as $key => $label): ?><option value="<?= h($key) ?>"<?= $key === $filters['type'] ? ' selected' : '' ?>><?= h($label) ?></option><?php endforeach ?></select></label>
    <button class="btn">Filtrer</button><a class="btn" href="<?= h(url('stocks')) ?>"><?= icon('arrow-left') ?>Lots</a>
  </form>
  <?php if ($list['items'] === []): ?><?= View::partial('composants/vide', ['title' => 'Aucun mouvement']) ?><?php else: ?>
  <div class="table-wrap"><table class="cards"><thead><tr><th>Date</th><th>Médicament</th><th>Lot</th><th>Type</th><th class="right">Quantité</th><th>Motif</th><th>Par</th></tr></thead>
  <tbody><?php foreach ($list['items'] as $row): ?><tr>
    <td class="nowrap"><?= h(formatDateTimeValue($row['cree_le'])) ?></td><td><strong><?= h($row['medicament']) ?></strong></td><td class="lot"><?= h($row['numero_lot']) ?></td>
    <td><?= h(Lot::MOUVEMENTS[$row['type']]) ?></td><td class="right"><strong><?= (int) $row['quantite'] > 0 ? '+' : '−' ?><?= h(abs((int) $row['quantite'])) ?></strong></td><td><?= h($row['motif'] ?? '–') ?></td><td><?= h($row['utilisateur'] ?? '–') ?></td>
  </tr><?php endforeach ?></tbody></table></div><?= View::partial('composants/pagination', ['list' => $list]) ?><?php endif ?>
</section>
