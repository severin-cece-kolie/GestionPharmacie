<?php use App\Core\{Money, View};
$labels = ['medicaments' => 'Médicaments', 'clients' => 'Clients', 'ventes' => 'Ventes']; ?>
<?php if ($timeline !== null): ?>
<section class="panel">
  <div class="panel-head"><h2>Unités en stock, par date de péremption</h2><a href="<?= h(url('produits_expires')) ?>">Voir les péremptions</a></div>
  <?= View::partial('composants/frise', ['timeline' => $timeline, 'user' => $user]) ?>
</section>
<?php endif ?>

<dl class="figures">
  <?php if ($today !== null): ?>
  <div><dt>Ventes du jour</dt><dd class="num"><?= h(formatMoney(Money::decimal($today['ca']))) ?><small><?= h($today['ventes']) ?> vente<?= $today['ventes'] > 1 ? 's' : '' ?></small></dd></div>
  <div><dt>Encaissé aujourd'hui</dt><dd class="num"><?= h(formatMoney(Money::decimal($today['encaisse']))) ?><small>remboursements déduits</small></dd></div>
  <div><dt>Recettes totales</dt><dd class="num"><?= h(formatMoney($receipts)) ?><small>depuis l'origine</small></dd></div>
  <?php endif ?>
  <?php foreach ($counts as $key => $count): ?>
  <div><dt><?= h($labels[$key]) ?></dt><dd class="num"><?= h(formatNumber($count)) ?></dd></div>
  <?php endforeach ?>
</dl>

<div class="cols">
  <?php if ($daily !== null): ?>
  <section class="panel c8">
    <div class="panel-head"><h2>Chiffre d'affaires des 14 derniers jours</h2><a href="<?= h(url('statistiques')) ?>">Voir les rapports</a></div>
    <?= View::partial('composants/graphique', ['daily' => $daily]) ?>
  </section>
  <?php endif ?>
  <?php if ($low !== null): ?>
  <section class="panel c4">
    <div class="panel-head"><h2>Stock faible</h2><?php if ($lowCount): ?><a href="<?= h(url('medicaments', ['statut' => 'faible'])) ?>"><?= h($lowCount) ?> au total</a><?php endif ?></div>
    <?php if ($low === []): ?><?= View::partial('composants/vide', ['title' => 'Aucun stock faible', 'text' => "Tous les médicaments dépassent leur seuil d'alerte.", 'iconName' => 'check-circle']) ?>
    <?php else: ?><ul class="list"><?php foreach ($low as $row): ?><li><span><?= h($row['nom']) ?></span><?= badge((int) $row['vendable'] <= 0 ? 'Rupture' : $row['vendable'] . ' sur ' . $row['seuil_alerte'], (int) $row['vendable'] <= 0 ? 'danger' : 'warning') ?></li><?php endforeach ?></ul><?php endif ?>
  </section>
  <?php endif ?>
  <?php if ($top !== null): ?>
  <section class="panel c8">
    <div class="panel-head"><h2>Médicaments les plus vendus</h2><span class="muted small">depuis l'origine</span></div>
    <?php if ($top === []): ?><?= View::partial('composants/vide', ['title' => 'Aucune vente pour le moment', 'text' => 'Le classement apparaîtra après la première vente.']) ?>
    <?php else: ?><table><thead><tr><th>Médicament</th><th class="right">Quantité vendue</th></tr></thead><tbody>
      <?php foreach ($top as $row): ?><tr><td><?= h($row['nom']) ?></td><td class="right"><?= h(formatNumber($row['total_vendu'])) ?></td></tr><?php endforeach ?></tbody></table><?php endif ?>
  </section>
  <?php endif ?>
</div>
