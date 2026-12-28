<?php use App\Core\View ?>
<section class="panel">
  <form class="filters" method="get"><input type="hidden" name="page" value="achats"><label class="grow">Fournisseur ou numéro de facture<input type="search" name="q" value="<?= h($keyword) ?>"></label><button class="btn"><?= icon('search') ?>Rechercher</button>
  <?php if ($user->can('achats.creer')): ?><a class="btn btn-primary" href="<?= h(url('achats', ['action' => 'create'])) ?>"><?= icon('plus-lg') ?>Recevoir une livraison</a><?php endif ?></form>
  <?php if ($list['items'] === []): ?><?= View::partial('composants/vide', ['title' => $keyword !== '' ? 'Aucune livraison ne correspond' : 'Aucune livraison', 'text' => 'Chaque livraison enregistrée ajoute ses boîtes au stock.', 'iconName' => 'truck']) ?><?php else: ?>
  <div class="table-wrap"><table class="cards"><thead><tr><th>Livraison</th><th>Date</th><th>Fournisseur</th><th>Facture</th><th class="right">Lignes</th><th class="right">Total</th><th>État</th></tr></thead>
  <tbody><?php foreach ($list['items'] as $row): ?><tr><td><a href="<?= h(url('achats', ['action' => 'show', 'id' => $row['id']])) ?>"><strong>n° <?= h($row['id']) ?></strong></a></td><td><?= h(formatDateValue($row['date_achat'])) ?></td><td><?= h($row['fournisseur']) ?></td><td><?= h($row['numero_facture'] ?? '–') ?></td><td class="right"><?= h($row['lignes']) ?></td><td class="right nowrap"><?= h(formatMoney($row['total'])) ?></td><td><?= $row['statut'] === 'recu' ? badge('Reçue', 'success') : badge('Annulée') ?></td></tr><?php endforeach ?></tbody></table></div>
  <?= View::partial('composants/pagination', ['list' => $list]) ?><?php endif ?>
</section>
