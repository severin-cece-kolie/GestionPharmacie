<?php use App\Core\{Money, View};
$s = static fn (int $n): string => $n > 1 ? 's' : '';
$tiles = array_filter([
    ['ventes.creer', url('ventes', ['action' => 'create']), 'bag-plus', 'Vendre', 'Servir un client et encaisser'],
    ['ventes.voir', url('ventes'), 'receipt', 'Retrouver une vente', 'Facture, retour ou paiement'],
    ['achats.creer', url('achats', ['action' => 'create']), 'truck', 'Recevoir une livraison', 'Ajouter des boîtes au stock'],
    ['medicaments.voir', url('medicaments'), 'search', 'Chercher un médicament', 'Prix, stock et péremption'],
], static fn (array $t): bool => $user->can($t[0]));

// A surveiller : [ton, icone, phrase, precision, adresse, bouton], du plus urgent au moins urgent.
$todo = [];
if ($timeline !== null && $timeline['expire']['unites'] > 0) {
    $n = $timeline['expire']['unites'];
    $todo[] = ['danger', 'calendar-x', formatNumber($n) . ' boîte' . $s($n) . ' périmée' . $s($n), 'À sortir du rayon.', url('produits_expires'), 'Voir lesquelles'];
}
if ($lowCount > 0) {
    $todo[] = ['warning', 'box-seam', $lowCount . ' médicament' . $s($lowCount) . ' presque épuisé' . $s($lowCount), implode(', ', array_column(array_slice($low, 0, 3), 'nom')) . ($lowCount > 3 ? '…' : '.'), url('medicaments', ['statut' => 'faible']), 'Voir la liste'];
}
if ($timeline !== null && $timeline['j30']['unites'] > 0) {
    $n = $timeline['j30']['unites'];
    $todo[] = ['warning', 'calendar-x', formatNumber($n) . ' boîte' . $s($n) . ' à vendre vite', 'Elles périment dans moins de 30 jours.', url('produits_expires'), 'Voir lesquelles'];
}
if ($debts !== null && (int) $debts['nombre'] > 0) {
    $n = (int) $debts['nombre'];
    $todo[] = ['neutral', 'cash-coin', formatMoney($debts['total']) . ' à encaisser', $n . ' vente' . $s($n) . ' pas encore payée' . $s($n) . ' en entier.', url('ventes', ['etat' => 'a_encaisser']), 'Voir les ventes'];
} ?>
<section aria-labelledby="actions-titre">
  <h2 class="lead" id="actions-titre">Que voulez-vous faire ?</h2>
  <div class="tiles"><?php foreach ($tiles as [$right, $href, $iconName, $title, $text]): ?>
    <a class="tile<?= $right === 'ventes.creer' ? ' tile-main' : '' ?>" href="<?= h($href) ?>"><?= icon($iconName) ?><strong><?= h($title) ?></strong><span><?= h($text) ?></span></a><?php endforeach ?></div>
</section>

<div class="cols">
  <div class="pile <?= $today !== null ? 'c7' : 'c12' ?>">
  <?php if ($timeline !== null || $debts !== null): ?>
  <section class="panel"><div class="panel-head"><h2>À surveiller</h2></div>
    <?php if ($todo === []): ?><?= View::partial('composants/vide', ['title' => 'Tout va bien', 'text' => 'Rien de périmé, rien d\'épuisé, rien à encaisser.', 'iconName' => 'check-circle']) ?>
    <?php else: ?><ul class="todo"><?php foreach ($todo as [$tone, $iconName, $title, $text, $href, $button]): ?>
      <li class="todo-<?= h($tone) ?>"><?= icon($iconName) ?><p><strong><?= h($title) ?></strong><span><?= h($text) ?></span></p><a class="btn" href="<?= h($href) ?>"><?= h($button) ?></a></li><?php endforeach ?></ul><?php endif ?>
  </section>
  <?php endif ?>
  <?php if ($daily !== null): ?>
  <section class="panel late"><div class="panel-head"><h2>Ventes des 14 derniers jours</h2></div><?= View::partial('composants/graphique', ['daily' => $daily]) ?></section>
  <?php endif ?>
  </div>
  <?php if ($today !== null): ?><div class="pile c5"><?php endif ?>
  <?php if ($today !== null): ?>
  <section class="panel"><div class="panel-head"><h2>Aujourd'hui</h2><a href="<?= h(url('statistiques')) ?>">Voir les rapports</a></div>
    <dl class="ledger num">
      <div class="main"><dt>Argent reçu</dt><dd><?= h(formatMoney(Money::decimal($today['encaisse']))) ?></dd></div>
      <div><dt>Ventes enregistrées</dt><dd><?= h($today['ventes']) ?></dd></div>
      <div><dt>Montant des ventes</dt><dd><?= h(formatMoney(Money::decimal($today['ca']))) ?></dd></div>
      <div><dt>Pas encore payé</dt><dd><?= h(formatMoney(Money::decimal($today['reste']))) ?></dd></div>
      <div><dt>Recettes totales depuis le début</dt><dd><?= h(formatMoney($receipts)) ?></dd></div>
    </dl>
  </section>
  <?php endif ?>
  <?php if ($top !== null): ?>
  <section class="panel late"><div class="panel-head"><h2>Les plus vendus</h2></div>
    <?php if ($top === []): ?><?= View::partial('composants/vide', ['title' => 'Aucune vente pour le moment', 'text' => 'Le classement apparaîtra après la première vente.']) ?>
    <?php else: ?><ul class="list"><?php foreach ($top as $row): ?><li><span><?= h($row['nom']) ?></span><strong class="num nowrap"><?= h(formatNumber($row['total_vendu'])) ?> vendu<?= $s((int) $row['total_vendu']) ?></strong></li><?php endforeach ?></ul><?php endif ?>
  </section>
  <?php endif ?>
  <?php if ($today !== null): ?></div><?php endif ?>
  <?php if ($timeline !== null): ?>
  <section class="panel late c12"><div class="panel-head"><h2>Combien de temps vos boîtes restent bonnes</h2><a href="<?= h(url('produits_expires')) ?>">Voir les péremptions</a></div>
    <?= View::partial('composants/frise', ['timeline' => $timeline, 'user' => $user]) ?></section>
  <?php endif ?>
</div>
<?php $parts = [];
foreach (['medicaments' => 'médicament', 'clients' => 'client', 'ventes' => 'vente'] as $key => $word) {
    if (isset($counts[$key])) {
        $parts[] = formatNumber($counts[$key]) . ' ' . $word . $s($counts[$key]);
    }
}
if ($parts !== []): ?><p class="muted">Dans la pharmacie : <?= h(implode(', ', $parts)) ?>.</p><?php endif ?>
