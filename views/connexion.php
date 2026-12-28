<?php $form = new App\Core\Form(['identifiant' => $identifiant]) ?>
<h1>Bonjour, connectez-vous</h1>
<?php foreach (App\Core\Session::takeFlash() as $flash): ?><div class="notice notice-<?= h($flash['type']) ?>"><p><?= h($flash['message']) ?></p></div><?php endforeach ?>
<?php if ($error !== null): ?><div class="notice notice-danger" role="alert"><p><?= h($error) ?></p></div><?php endif ?>
<form method="post" action="<?= h(url('connexion')) ?>">
  <?= csrfField() ?>
  <?= $form->input('identifiant', 'Identifiant', 'text', ['required' => true, 'autocomplete' => 'username', 'autocapitalize' => 'none', 'spellcheck' => 'false', 'autofocus' => true]) ?>
  <?= $form->input('mot_de_passe', 'Mot de passe', 'password', ['required' => true, 'autocomplete' => 'current-password']) ?>
  <div class="form-actions"><button class="btn btn-primary btn-big" type="submit">Se connecter</button></div>
</form>
<p class="help">Mot de passe oublié ? Demandez à l'administrateur de la pharmacie d'en créer un nouveau.</p>
