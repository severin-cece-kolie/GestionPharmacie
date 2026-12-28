<?php $form = new App\Core\Form($values, $errors) ?>
<section class="panel narrow"><form class="panel-body" method="post" action="<?= h(url('parametres')) ?>"><?= csrfField() ?>
  <?= $form->input('pharmacie_nom', 'Nom de la pharmacie', 'text', ['required' => true, 'maxlength' => 120], 'Imprimé en haut des factures.') ?>
  <?= $form->input('pharmacie_adresse', 'Adresse', 'text', ['maxlength' => 255]) ?>
  <div class="field-row"><?= $form->input('pharmacie_telephone', 'Téléphone', 'tel', ['maxlength' => 60]) ?><?= $form->input('pharmacie_email', 'E-mail', 'email', ['maxlength' => 150]) ?></div>
  <?= $form->input('facture_mention', 'Mention en bas de facture', 'text', ['maxlength' => 500]) ?>
  <div class="field-row"><?= $form->input('jours_alerte_peremption', 'Alerte de péremption (jours)', 'number', ['required' => true, 'min' => 1, 'max' => 365]) ?><?= $form->select('client_defaut_id', 'Client par défaut à la caisse', $clients, [], 'Aucun') ?></div>
  <div class="form-actions"><button class="btn btn-primary" type="submit">Enregistrer</button></div></form></section>
