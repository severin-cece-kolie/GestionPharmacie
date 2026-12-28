<?php use App\Core\{Money, View}; $m = static fn (int $cents): string => formatMoney(Money::decimal($cents)); $partial = $summary['ca_sans_cout'] > 0 ?>
<section class="panel"><form class="filters" method="get"><input type="hidden" name="page" value="statistiques"><label>Du<input type="date" name="du" value="<?= h($from) ?>"></label><label>Au<input type="date" name="au" value="<?= h($to) ?>"></label><button class="btn">Afficher</button><a class="btn" href="<?= h(url('statistiques', ['action' => 'export', 'du' => $from, 'au' => $to])) ?>"><?= icon('download') ?>Exporter les ventes (CSV)</a></form></section>
<dl class="figures">
  <div><dt>Chiffre d'affaires</dt><dd class="num"><?= h($m($summary['ca'])) ?><small><?= h($summary['ventes']) ?> ventes, retours déduits</small></dd></div>
  <div><dt>Encaissé</dt><dd class="num"><?= h($m($summary['encaisse'])) ?><small>remboursements déduits</small></dd></div>
  <div><dt>Reste à encaisser</dt><dd class="num"><?= h($m($summary['reste'])) ?><small>sur ces ventes</small></dd></div>
  <div><dt>Marge brute<?= $partial ? ' (partielle)' : '' ?></dt><dd class="num"><?= h($m($summary['marge'])) ?><small>coût d'achat : <?= h($m($summary['cout'])) ?></small></dd></div>
  <div><dt>Dépenses</dt><dd class="num"><?= h($m($summary['depenses'])) ?></dd></div>
  <div><dt>Résultat<?= $partial ? ' (partiel)' : '' ?></dt><dd class="num"><?= h($m($summary['resultat'])) ?><small>marge moins dépenses</small></dd></div>
</dl>
<?php if ($partial): ?><div class="notice notice-warning"><?= icon('exclamation-triangle') ?><p><?= h($m($summary['ca_sans_cout'])) ?> de ventes ne sont pas comptés dans la marge ni dans le résultat : leur prix d'achat est inconnu (stock d'avant la gestion des lots, ou saisi sans prix d'achat).</p></div><?php endif ?>
<section class="panel"><div class="panel-head"><h2>Chiffre d'affaires par jour</h2></div><?= View::partial('composants/graphique', ['daily' => $daily]) ?></section>
<div class="cols">
  <?php foreach ([['Les plus vendus sur la période', $top], ["Les plus vendus depuis l'origine", $topAll]] as [$title, $rows]): ?>
  <section class="panel c6"><div class="panel-head"><h2><?= h($title) ?></h2></div><?php if ($rows === []): ?><?= View::partial('composants/vide', ['title' => 'Aucune vente']) ?><?php else: ?>
  <div class="table-wrap"><table><thead><tr><th>Médicament</th><th class="right">Quantité</th><th class="right">Montant</th></tr></thead><tbody><?php foreach ($rows as $row): ?><tr><td><?= h($row['nom']) ?></td><td class="right"><?= h(formatNumber($row['total_vendu'])) ?></td><td class="right nowrap"><?= h(formatMoney($row['ca'])) ?></td></tr><?php endforeach ?></tbody></table></div><?php endif ?></section>
  <?php endforeach ?>
  <section class="panel c6"><div class="panel-head"><h2>Par vendeur</h2></div><?php if ($sellers === []): ?><?= View::partial('composants/vide', ['title' => 'Aucune vente sur la période']) ?><?php else: ?>
  <div class="table-wrap"><table><thead><tr><th>Vendeur</th><th class="right">Ventes</th><th class="right">Montant</th></tr></thead><tbody><?php foreach ($sellers as $row): ?><tr><td><?= h($row['vendeur']) ?></td><td class="right"><?= h($row['ventes']) ?></td><td class="right nowrap"><?= h(formatMoney($row['ca'])) ?></td></tr><?php endforeach ?></tbody></table></div><?php endif ?></section>
  <section class="panel c6"><div class="panel-head"><h2>Unités en stock, par date de péremption</h2></div><?= View::partial('composants/frise', ['timeline' => $timeline, 'user' => $user]) ?><div class="panel-foot">Recettes depuis l'origine : <strong class="num"><?= h(formatMoney($receipts)) ?></strong></div></section>
</div>
