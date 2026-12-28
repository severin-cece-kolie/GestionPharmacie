<?php $form = new App\Core\Form($values, $errors) ?>
<section class="panel narrow">
  <form class="panel-body" method="post" action="<?= h(url('medicaments', $row === null ? ['action' => 'create'] : ['action' => 'edit', 'id' => $row['id']])) ?>">
    <?= csrfField() ?>
    <?= $form->input('nom', 'Nom', 'text', ['required' => true, 'maxlength' => 150], 'Précisez le dosage et la forme, par exemple « Paracétamol 500 mg, boîte de 16 ».') ?>
    <?= $form->select('categorie_id', 'Catégorie', $categories, [], 'Sans catégorie') ?>
    <div class="field-row">
      <?= $form->money('prix', 'Prix de vente', ['required' => true]) ?>
      <?= $form->input('seuil_alerte', "Seuil d'alerte", 'number', ['required' => true, 'min' => 0], 'Le stock est signalé faible à partir de cette quantité.') ?>
    </div>
    <?php if ($row === null): ?>
    <fieldset><legend>Stock de départ</legend><div class="field-row">
      <?= $form->input('quantite', 'Quantité', 'number', ['required' => true, 'min' => 0]) ?>
      <?= $form->input('date_expiration', "Date d'expiration", 'date', ['required' => true]) ?></div><div class="field-row">
      <?= $form->input('numero_lot', 'Numéro de lot', 'text', ['maxlength' => 60]) ?>
      <?= $form->money('prix_achat', "Prix d'achat unitaire", [], 'Sert à calculer la marge.') ?></div>
    </fieldset>
    <?php else: ?>
    <div class="field"><label class="check"><input type="checkbox" name="actif" value="1"<?= (int) $values['actif'] ? ' checked' : '' ?>> En vente (décochez pour archiver)</label></div>
    <br><div class="notice"><?= icon('box-seam') ?><p><?= h($row['quantite']) ?> en stock. La quantité et la date de péremption se corrigent <a href="<?= h(url('stocks', ['medicament' => $row['id']])) ?>">lot par lot</a>, avec un motif.</p></div>
    <?php endif ?>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Enregistrer</button><a class="btn" href="<?= h(url('medicaments')) ?>">Annuler</a></div>
  </form>
</section>
