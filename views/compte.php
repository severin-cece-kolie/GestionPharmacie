<?php $form = new App\Core\Form([]) ?>
<div class="narrow stack">
  <?php if ($user->doitChangerMdp): ?><div class="notice notice-warning"><?= icon('key') ?><p>Votre mot de passe a été choisi par un administrateur. Remplacez-le pour continuer.</p></div><?php endif ?>
  <section class="panel">
    <div class="panel-head"><h2><?= h($user->nom) ?></h2><?= badge($user->roleNom) ?></div>
    <form class="panel-body" method="post" action="<?= h(url('compte')) ?>">
      <?= csrfField() ?>
      <?php if ($error !== null): ?><div class="notice notice-danger" role="alert"><p><?= h($error) ?></p></div><br><?php endif ?>
      <?= $form->input('actuel', 'Mot de passe actuel', 'password', ['required' => true, 'autocomplete' => 'current-password']) ?>
      <?= $form->input('nouveau', 'Nouveau mot de passe', 'password', ['required' => true, 'autocomplete' => 'new-password', 'minlength' => 10], '10 caractères au minimum. Une phrase courte fait un bon mot de passe.') ?>
      <?= $form->input('confirmation', 'Nouveau mot de passe, encore une fois', 'password', ['required' => true, 'autocomplete' => 'new-password']) ?>
      <div class="form-actions"><button class="btn btn-primary" type="submit">Changer le mot de passe</button></div>
    </form>
  </section>
</div>
