<?php use App\Core\{Clock, View}; $today = Clock::today(); $limit = Clock::inDays($alertDays) ?>
<section class="panel">
  <form class="filters" method="get"><input type="hidden" name="page" value="stocks">
    <?php if ($filters['medicament']): ?><input type="hidden" name="medicament" value="<?= h($filters['medicament']) ?>"><?php endif ?>
    <label class="grow">Médicament ou numéro de lot<input type="search" name="q" value="<?= h($filters['q']) ?>"></label>
    <label>Afficher<select name="etat"><?php foreach (['' => 'Lots en stock', 'expire' => 'Lots périmés', 'bientot' => 'Bientôt périmés', 'tous' => 'Tous, même vides'] as $key => $label): ?><option value="<?= h($key) ?>"<?= $key === $filters['etat'] ? ' selected' : '' ?>><?= h($label) ?></option><?php endforeach ?></select></label>
    <button class="btn"><?= icon('search') ?>Rechercher</button>
    <a class="btn" href="<?= h(url('stocks', array_filter(['action' => 'mouvements', 'medicament' => $filters['medicament']]))) ?>"><?= icon('arrow-left-right') ?>Entrées et sorties</a>
    <?php if ($filters['medicament']): ?><a class="btn" href="<?= h(url('stocks')) ?>">Tous les médicaments</a><?php endif ?>
  </form>
  <?php if ($list['items'] === []): ?><?= View::partial('composants/vide', ['title' => 'Aucun lot', 'text' => 'Les lots sont créés à la réception des achats.', 'iconName' => 'box-seam']) ?>
  <?php else: ?>
  <div class="table-wrap"><table class="cards">
    <thead><tr><th>Médicament</th><th>Lot</th><th>Péremption</th><th class="right">Quantité</th><th class="right">Prix d'achat</th><th>Fournisseur</th><th></th></tr></thead>
    <tbody><?php foreach ($list['items'] as $lot): $expired = $lot['date_expiration'] < $today; ?><tr>
      <td><strong><?= h($lot['medicament']) ?></strong></td><td class="lot"><?= h($lot['numero_lot']) ?></td>
      <td><?= (int) $lot['quantite'] === 0 ? h(formatDateValue($lot['date_expiration'])) : badge(formatDateValue($lot['date_expiration']), $expired ? 'danger' : ($lot['date_expiration'] <= $limit ? 'warning' : 'success')) ?></td>
      <td class="right"><?= h(formatNumber($lot['quantite'])) ?></td>
      <td class="right nowrap"><?= $lot['prix_achat'] === null ? '<span class="muted">Inconnu</span>' : h(formatMoney($lot['prix_achat'])) ?></td>
      <td><?= h($lot['fournisseur'] ?? '–') ?></td>
      <td><div class="row-actions"><a class="btn btn-row" href="<?= h(url('stocks', ['action' => 'mouvements', 'lot' => $lot['id']])) ?>" aria-label="Mouvements du lot"><?= icon('arrow-left-right') ?>Historique</a>
        <?php if ($user->can('stocks.ajuster')): ?><a class="btn btn-row" href="<?= h(url('stocks', ['action' => 'ajuster', 'id' => $lot['id']])) ?>" aria-label="Ajuster le lot"><?= icon('sliders') ?>Corriger</a><?php endif ?></div></td>
    </tr><?php endforeach ?></tbody></table></div>
  <?= View::partial('composants/pagination', ['list' => $list]) ?>
  <?php endif ?>
</section>
