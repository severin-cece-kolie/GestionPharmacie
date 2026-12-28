<?php $form = new App\Core\Form($values, $errors) ?>
<section class="panel narrow">
  <div class="panel-head"><h2><?= h($lot['medicament']) ?>, lot <?= h($lot['numero_lot']) ?></h2><span><?= h($lot['quantite']) ?> en stock</span></div>
  <form class="panel-body" method="post" action="<?= h(url('stocks', ['action' => 'ajuster', 'id' => $lot['id']])) ?>">
    <?= csrfField() ?><input type="hidden" name="attendu" value="<?= h($values['attendu']) ?>">
    <div class="field-row"><?= $form->input('quantite', 'Quantité réelle', 'number', ['required' => true, 'min' => 0], 'Ce qu\'il reste vraiment en rayon.') ?>
    <?= $form->input('date_expiration', "Date d'expiration", 'date', ['required' => true]) ?></div>
    <?= $form->select('type', 'Raison', $types, ['required' => true], 'Choisir') ?>
    <?= $form->input('motif', 'Explication', 'text', ['required' => true, 'maxlength' => 255], "Conservé dans l'historique du lot.") ?>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Enregistrer la correction</button><a class="btn" href="<?= h(url('stocks')) ?>">Annuler</a></div>
  </form>
</section>
