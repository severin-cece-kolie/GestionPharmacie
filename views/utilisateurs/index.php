<?php use App\Core\View ?>
<section class="panel">
  <form class="filters" method="get"><input type="hidden" name="page" value="utilisateurs"><label class="grow">Nom ou identifiant<input type="search" name="q" value="<?= h($keyword) ?>"></label><button class="btn"><?= icon('search') ?>Rechercher</button><a class="btn" href="<?= h(url('utilisateurs', ['action' => 'roles'])) ?>"><?= icon('shield-lock') ?>Rôles et droits</a><a class="btn btn-primary" href="<?= h(url('utilisateurs', ['action' => 'create'])) ?>"><?= icon('plus-lg') ?>Créer un compte</a></form>
  <?php if ($list['items'] === []): ?><?= View::partial('composants/vide', ['title' => 'Aucun compte ne correspond']) ?><?php else: ?>
  <div class="table-wrap"><table class="cards"><thead><tr><th>Nom</th><th>Identifiant</th><th>Rôle</th><th>Employé</th><th>Dernière connexion</th><th>État</th><th></th></tr></thead>
  <tbody><?php foreach ($list['items'] as $row): ?><tr><td><strong><?= h($row['nom']) ?></strong></td><td><?= h($row['identifiant']) ?></td><td><?= h($row['role']) ?></td><td><?= h($row['employe'] ?? '–') ?></td><td><?= h($row['derniere_connexion'] ? formatDateTimeValue($row['derniere_connexion']) : 'Jamais') ?></td><td><?= (int) $row['actif'] ? badge('Actif', 'success') : badge('Désactivé') ?></td>
  <td><div class="row-actions"><?php if ($user->isAdmin() || $row['role_code'] !== 'administrateur'): ?><a class="btn btn-icon" href="<?= h(url('utilisateurs', ['action' => 'edit', 'id' => $row['id']])) ?>" aria-label="Modifier <?= h($row['nom']) ?>" title="Modifier"><?= icon('pencil-square') ?></a><?php endif ?></div></td></tr><?php endforeach ?></tbody></table></div>
  <?= View::partial('composants/pagination', ['list' => $list]) ?><?php endif ?>
</section>
