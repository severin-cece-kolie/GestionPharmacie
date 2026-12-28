<?php use App\Models\Vente; $form = new App\Core\Form($values, $errors) ?>
<section class="panel"><div class="panel-head"><h2>Vente <?= h(Vente::numero($sale['id'])) ?>, <?= h($sale['client_nom']) ?></h2><span class="muted">Payé : <?= h(formatMoney($sale['montant_paye'])) ?></span></div>
  <form method="post" action="<?= h(url('ventes', ['action' => 'retour', 'id' => $sale['id']])) ?>"><?= csrfField() ?>
    <div class="table-wrap"><table class="cards"><thead><tr><th>Médicament</th><th class="right">Vendus</th><th class="right">Déjà rendus</th><th class="right">Prix unitaire</th><th class="right">Quantité rendue</th></tr></thead>
    <tbody><?php foreach ($lines as $line): $left = (int) $line['quantite'] - (int) $line['quantite_retournee']; ?><tr><td><strong><?= h($line['medicament_nom']) ?></strong></td><td class="right"><?= h($line['quantite']) ?></td><td class="right"><?= h($line['quantite_retournee']) ?></td><td class="right nowrap"><?= h(formatMoney($line['prix_unitaire'])) ?></td>
      <td class="right"><input class="qty" type="number" name="quantites[<?= h($line['id']) ?>]" min="0" max="<?= $left ?>" value="<?= h($quantities[(int) $line['id']] ?? 0) ?>"<?= $left === 0 ? ' disabled' : '' ?> aria-label="Quantité rendue de <?= h($line['medicament_nom']) ?>"></td></tr><?php endforeach ?></tbody></table></div>
    <div class="panel-foot"><div class="narrow">
      <?php if (isset($errors['quantites'])): ?><div class="notice notice-danger" role="alert"><p><?= h($errors['quantites']) ?></p></div><br><?php endif ?>
      <div class="field-row"><?= $form->input('motif', 'Motif', 'text', ['required' => true, 'maxlength' => 255]) ?><?= $form->select('mode', 'Mode de remboursement', Vente::MODES, ['required' => true]) ?></div>
      <div class="field"><label class="check"><input type="checkbox" name="remettre_en_stock" value="1"<?= ($values['remettre_en_stock'] ?? '') === '1' ? ' checked' : '' ?>> Remettre en vente les articles rendus</label><p class="help">Laissez décoché si l'emballage est ouvert ou si la conservation n'est pas certaine : les articles seront comptés comme perdus.</p></div>
      <div class="form-actions"><button class="btn btn-primary" type="submit">Enregistrer le retour</button><a class="btn" href="<?= h(url('ventes', ['action' => 'show', 'id' => $sale['id']])) ?>">Annuler</a></div>
    </div></div></form></section>
