<?php $form = new App\Core\Form($values, $errors) ?>
<section class="panel narrow"><form class="panel-body" method="post" action="<?= h(url('depenses', ['action' => 'create'])) ?>"><?= csrfField() ?>
  <?= $form->input('libelle', 'Libellé', 'text', ['required' => true, 'maxlength' => 150]) ?>
  <?= $form->select('type', 'Type', App\Models\Depense::TYPES, ['required' => true], 'Choisir') ?>
  <div class="field-row"><?= $form->money('montant', 'Montant', ['required' => true]) ?><?= $form->input('date_depense', 'Date', 'date', ['required' => true]) ?></div>
  <div class="form-actions"><button class="btn btn-primary" type="submit">Enregistrer</button><a class="btn" href="<?= h(url('depenses')) ?>">Annuler</a></div></form></section>
