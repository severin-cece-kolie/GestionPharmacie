<?php use App\Core\View; use App\Models\Vente; $filtered = array_filter($filters) !== [] ?>
<section class="panel">
  <form class="filters" method="get"><input type="hidden" name="page" value="ventes">
    <label class="grow">Client ou numéro<input type="search" name="q" value="<?= h($filters['q']) ?>"></label>
    <label>Paiement<select name="etat"><option value="">Tous</option><option value="a_encaisser"<?= $filters['etat'] === 'a_encaisser' ? ' selected' : '' ?>>Reste à encaisser</option><?php foreach (Vente::ETATS as $key => [$label]): ?><option value="<?= h($key) ?>"<?= $key === $filters['etat'] ? ' selected' : '' ?>><?= h($label) ?></option><?php endforeach ?></select></label>
    <label>Du<input type="date" name="du" value="<?= h($filters['du']) ?>"></label><label>Au<input type="date" name="au" value="<?= h($filters['au']) ?>"></label>
    <button class="btn"><?= icon('search') ?>Rechercher</button>
  </form>
  <?php if ($list['items'] === []): ?><?= $filtered ? View::partial('composants/vide', ['title' => 'Aucune vente ne correspond', 'text' => 'Changez les filtres ou la période.', 'iconName' => 'search']) : View::partial('composants/vide', ['title' => 'Aucune vente', 'text' => 'Les ventes enregistrées à la caisse apparaîtront ici.', 'iconName' => 'receipt']) ?>
  <?php else: ?>
  <div class="table-wrap"><table class="cards"><thead><tr><th>Numéro</th><th>Client</th><th>Date</th><th class="right wide">Articles</th><th class="right">Total</th><th class="right">Payé</th><th class="right">Reste</th><th>État</th><th></th></tr></thead>
  <tbody><?php foreach ($list['items'] as $sale): $show = url('ventes', ['action' => 'show', 'id' => $sale['id']]); ?><tr>
    <td><a href="<?= h($show) ?>"><strong><?= h(Vente::numero($sale['id'])) ?></strong></a></td><td><?= h($sale['client_nom']) ?></td><td class="nowrap"><?= h(formatDateTimeValue($sale['date_vente'])) ?></td>
    <td class="right wide"><?= h($sale['nombre_articles']) ?></td><td class="right nowrap"><?= h(formatMoney($sale['total_net'])) ?></td><td class="right nowrap"><?= h(formatMoney($sale['montant_paye'])) ?></td><td class="right nowrap"><?= (float) $sale['reste'] > 0 ? h(formatMoney($sale['reste'])) : '–' ?></td>
    <td><?= badge(...Vente::ETATS[$sale['etat']]) ?></td>
    <td><div class="row-actions">
      <?php if ((float) $sale['reste'] > 0 && $user->can('ventes.encaisser')): ?><a class="btn btn-row" href="<?= h(url('ventes', ['action' => 'regler', 'id' => $sale['id']])) ?>" aria-label="Encaisser le reste"><?= icon('cash-coin') ?>Encaisser</a><?php endif ?>
      <a class="btn btn-row" href="<?= h($show) ?>" aria-label="Voir la vente"><?= icon('eye') ?>Voir</a></div></td>
  </tr><?php endforeach ?></tbody></table></div><?= View::partial('composants/pagination', ['list' => $list]) ?><?php endif ?>
</section>
