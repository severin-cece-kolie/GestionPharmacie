<?php use App\Models\Vente; $returned = (float) $sale['total_retours'] > 0 ?>
<div class="print-bar"><button class="btn btn-primary" type="button" data-print><?= icon('printer') ?>Imprimer</button><a class="btn" href="<?= h(url('ventes', ['action' => 'show', 'id' => $sale['id']])) ?>">Revenir à la vente</a></div>
<article class="invoice">
  <header><div><h1><?= h($settings['pharmacie_nom']) ?></h1><?php foreach (['pharmacie_adresse', 'pharmacie_telephone', 'pharmacie_email'] as $key): if ($settings[$key] !== ''): ?><p><?= h($settings[$key]) ?></p><?php endif; endforeach ?></div>
    <div class="right"><h2>Facture <?= h(Vente::numero($sale['id'])) ?></h2><p><?= h(formatDateTimeValue($sale['date_vente'])) ?></p><?php if ($sale['statut'] === 'annulee'): ?><p class="void">Vente annulée</p><?php endif ?></div></header>
  <p>Client : <strong><?= h($sale['client_nom']) ?></strong>, <?= h($sale['client_telephone']) ?></p><br>
  <table><thead><tr><th>Médicament</th><th class="right">Quantité</th><th class="right">Prix unitaire</th><th class="right">Total</th></tr></thead>
  <tbody><?php foreach ($lines as $line): ?><tr><td><?= h($line['medicament_nom']) ?></td><td class="right"><?= h($line['quantite']) ?></td><td class="right nowrap"><?= h(formatMoney($line['prix_unitaire'])) ?></td><td class="right nowrap"><?= h(formatMoney($line['total_ligne'])) ?></td></tr><?php endforeach ?></tbody></table>
  <div class="sums num">
    <?php if ($returned): ?><div><span>Sous-total</span><span><?= h(formatMoney($sale['total_brut'])) ?></span></div><div><span>Articles rendus</span><span>−<?= h(formatMoney($sale['total_retours'])) ?></span></div><?php endif ?>
    <div class="main"><span>Total</span><span><?= h(formatMoney($sale['total_net'])) ?></span></div>
    <div><span>Payé</span><span><?= h(formatMoney($sale['montant_paye'])) ?></span></div>
    <?php if ((float) $sale['reste'] > 0): ?><div><strong>Reste à payer</strong><strong><?= h(formatMoney($sale['reste'])) ?></strong></div><?php endif ?>
  </div>
  <?php if ($settings['facture_mention'] !== ''): ?><footer><?= h($settings['facture_mention']) ?></footer><?php endif ?>
</article>
