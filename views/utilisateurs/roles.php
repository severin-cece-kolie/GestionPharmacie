<?php $admin = $user->isAdmin() ?>
<form class="panel" method="post" action="<?= h(url('utilisateurs', ['action' => 'roles'])) ?>"><?= csrfField() ?>
  <div class="panel-head"><p class="muted">L'administrateur a tous les droits. <?= $admin ? 'Les changements s\'appliquent aussitôt aux personnes connectées.' : 'Seul un administrateur peut modifier ce tableau.' ?></p></div>
  <div class="table-wrap"><table class="matrix"><thead><tr><th>Droit</th><?php foreach ($roles as $role): ?><th><?= h($role['nom']) ?></th><?php endforeach ?></tr></thead><tbody>
  <?php foreach ($catalogue as $group => $permissions): ?><tr class="group"><td colspan="<?= count($roles) + 1 ?>"><?= h($group) ?></td></tr>
    <?php foreach ($permissions as $code => $label): ?><tr><td><?= h($label) ?></td><?php foreach ($roles as $id => $role): $all = $role['code'] === 'administrateur'; ?><td><input type="checkbox" name="droits[<?= h($id) ?>][]" value="<?= h($code) ?>" aria-label="<?= h($role['nom'] . ' : ' . $label) ?>"<?= $all || in_array($code, $role['permissions'], true) ? ' checked' : '' ?><?= $all || !$admin ? ' disabled' : '' ?>></td><?php endforeach ?></tr><?php endforeach ?>
  <?php endforeach ?></tbody></table></div>
  <div class="panel-foot actions"><?php if ($admin): ?><button class="btn btn-primary" type="submit">Enregistrer les droits</button><?php endif ?><a class="btn" href="<?= h(url('utilisateurs')) ?>">Revenir aux utilisateurs</a></div></form>
