<?php use App\Models\Vente; $id = $sale['id']; $live = $sale['statut'] !== 'annulee'; $returned = (float) $sale['total_retours'] > 0; $modes = new App\Core\Form(['mode' => 'especes']) ?>
<div class="actions">
  <a class="btn" href="<?= h(url('ventes')) ?>"><?= icon('arrow-left') ?>Ventes</a>
  <a class="btn" href="<?= h(url('ventes', ['action' => 'facture', 'id' => $id])) ?>"><?= icon('printer') ?>Facture</a>
  <?php if ((float) $sale['reste'] > 0 && $user->can('ventes.encaisser')): ?><a class="btn btn-primary" href="<?= h(url('ventes', ['action' => 'regler', 'id' => $id])) ?>"><?= icon('cash-coin') ?>Encaisser le reste</a><?php endif ?>
  <?php if ($live && (int) $sale['nombre_articles'] > 0 && $user->can('retours.creer')): ?><a class="btn" href="<?= h(url('ventes', ['action' => 'retour', 'id' => $id])) ?>"><?= icon('arrow-counterclockwise') ?>Reprendre un article</a><?php endif ?>
  <?php if ($live && $user->can('ventes.annuler')): ?><button class="btn btn-danger" type="button" data-open="annuler"><?= icon('slash-circle') ?>Annuler la vente</button><?php endif ?>
</div>
<?php if (!$live): ?><div class="notice notice-warning"><?= icon('slash-circle') ?><p>Vente annulée le <?= h(formatDateTimeValue($sale['annulee_le'])) ?><?= $sale['annulateur'] ? ' par ' . h($sale['annulateur']) : '' ?>. Motif : <?= h($sale['motif_annulation']) ?></p></div><?php endif ?>
<div class="cols">
  <section class="panel c4"><div class="panel-body"><dl class="facts">
    <div><dt>Client</dt><dd><?= h($sale['client_nom']) ?><br><span class="muted small"><?= h($sale['client_telephone']) ?></span></dd></div>
    <div><dt>Date</dt><dd><?= h(formatDateTimeValue($sale['date_vente'])) ?></dd></div>
    <?php if ($sale['vendeur']): ?><div><dt>Vendeur</dt><dd><?= h($sale['vendeur']) ?></dd></div><?php endif ?>
    <div><dt>Total<?= $returned ? ' après retours' : '' ?></dt><dd class="big num"><?= h(formatMoney($sale['total_net'])) ?></dd></div>
    <div><dt>Payé</dt><dd class="num"><?= h(formatMoney($sale['montant_paye'])) ?></dd></div>
    <div><dt>Reste à payer</dt><dd class="num"><?= h(formatMoney($sale['reste'])) ?></dd></div>
    <div><dt>État</dt><dd><?= badge(...Vente::ETATS[$sale['etat']]) ?></dd></div>
  </dl></div></section>
  <div class="c8 stack">
    <section class="panel"><div class="panel-head"><h2>Médicaments vendus</h2></div><div class="table-wrap"><table class="cards">
      <thead><tr><th>Médicament</th><th>Lots</th><th class="right">Quantité</th><?php if ($returned): ?><th class="right">Rendus</th><?php endif ?><th class="right">Prix unitaire</th><th class="right">Total</th></tr></thead>
      <tbody><?php foreach ($lines as $line): ?><tr><td><strong><?= h($line['medicament_nom']) ?></strong></td><td class="lot"><?= h($line['lots'] ?? '–') ?></td><td class="right"><?= h($line['quantite']) ?></td><?php if ($returned): ?><td class="right"><?= h($line['quantite_retournee']) ?></td><?php endif ?><td class="right nowrap"><?= h(formatMoney($line['prix_unitaire'])) ?></td><td class="right nowrap"><?= h(formatMoney($line['total_ligne'])) ?></td></tr><?php endforeach ?></tbody></table></div></section>
    <?php if ($payments !== []): ?><section class="panel"><div class="panel-head"><h2>Paiements</h2></div><div class="table-wrap"><table class="cards">
      <thead><tr><th>Date</th><th>Type</th><th>Mode</th><th>Par</th><th class="right">Montant</th></tr></thead>
      <tbody><?php foreach ($payments as $p): ?><tr><td class="nowrap"><?= h(formatDateTimeValue($p['cree_le'])) ?></td><td><?= $p['type'] === 'remboursement' ? 'Remboursement' : 'Encaissement' ?></td><td><?= h(Vente::modeLabel($p['mode'])) ?></td><td><?= h($p['utilisateur'] ?? '–') ?></td><td class="right nowrap"><?= h(formatMoney($p['montant'])) ?></td></tr><?php endforeach ?></tbody></table></div></section><?php endif ?>
    <?php if ($returns !== []): ?><section class="panel"><div class="panel-head"><h2>Articles repris</h2></div><div class="table-wrap"><table class="cards">
      <thead><tr><th>Date</th><th>Motif</th><th>Par</th><th class="right">Articles</th><th class="right">Remboursé</th></tr></thead>
      <tbody><?php foreach ($returns as $r): ?><tr><td class="nowrap"><?= h(formatDateTimeValue($r['cree_le'])) ?></td><td><?= h($r['motif']) ?></td><td><?= h($r['utilisateur']) ?></td><td class="right"><?= h($r['articles']) ?></td><td class="right nowrap"><?= h(formatMoney($r['montant_rembourse'])) ?></td></tr><?php endforeach ?></tbody></table></div></section><?php endif ?>
  </div>
</div>
<?php if ($live && $user->can('ventes.annuler')): ?>
<dialog id="annuler" aria-labelledby="annuler-titre"><form method="post" action="<?= h(url('ventes', ['action' => 'delete', 'id' => $id])) ?>"><?= csrfField() ?>
  <h2 id="annuler-titre">Annuler la vente <?= h(Vente::numero($id)) ?></h2>
  <p>Le stock sera remis en place<?= (float) $sale['montant_paye'] > 0 ? ' et ' . h(formatMoney($sale['montant_paye'])) . ' seront à rembourser' : '' ?>. La vente restera visible, marquée « Annulée ».</p>
  <?= $modes->input('motif', 'Motif', 'text', ['required' => true, 'maxlength' => 255]) ?><?= $modes->select('mode', 'Mode de remboursement', Vente::MODES, ['required' => true]) ?>
  <div class="form-actions"><button class="btn" type="button" data-close>Garder la vente</button><button class="btn btn-danger" type="submit">Annuler la vente</button></div></form></dialog>
<?php endif ?>
