<?php use App\Core\View; use App\Models\Medicament;
$add = $user->can('medicaments.gerer') ? '<a class="btn btn-primary" href="' . h(url('medicaments', ['action' => 'create'])) . '">' . icon('plus-lg') . 'Ajouter un médicament</a>' : '';
$filtered = $filters['q'] !== '' || $filters['categorie'] || $filters['statut'] !== ''; ?>
<section class="panel">
  <form class="filters" method="get"><input type="hidden" name="page" value="medicaments">
    <label class="grow">Nom<input type="search" name="q" value="<?= h($filters['q']) ?>"></label>
    <label>Catégorie<select name="categorie"><option value="">Toutes</option><?php foreach ($categories as $id => $nom): ?><option value="<?= h($id) ?>"<?= $id === $filters['categorie'] ? ' selected' : '' ?>><?= h($nom) ?></option><?php endforeach ?></select></label>
    <label>Statut<select name="statut"><option value="">Tous les actifs</option><?php foreach (Medicament::STATUTS as $key => $label): ?><option value="<?= h($key) ?>"<?= $key === $filters['statut'] ? ' selected' : '' ?>><?= h($label) ?></option><?php endforeach ?></select></label>
    <button class="btn"><?= icon('search') ?>Rechercher</button><?= $add ?>
  </form>
  <?php if ($list['items'] === []): ?>
  <?= $filtered ? View::partial('composants/vide', ['title' => 'Aucun médicament ne correspond', 'text' => 'Changez les filtres ou le nom recherché.', 'iconName' => 'search']) : View::partial('composants/vide', ['title' => 'Aucun médicament', 'text' => 'Ajoutez un premier médicament avec son stock et sa date de péremption.', 'iconName' => 'capsule']) ?>
  <?php else: ?>
  <div class="table-wrap"><table class="cards">
    <thead><tr><th>Nom</th><th>Catégorie</th><th class="right">Prix</th><th class="right">En stock</th><th>Prochaine péremption</th><th>Statut</th><th></th></tr></thead>
    <tbody><?php foreach ($list['items'] as $row): ?><tr>
      <td><strong><?= h($row['nom']) ?></strong></td>
      <td><?= h($row['categorie'] ?? '–') ?></td>
      <td class="right nowrap"><?= h(formatMoney($row['prix'])) ?></td>
      <td class="right"><?= h(formatNumber($row['quantite'])) ?></td>
      <td><?= h((int) $row['quantite'] > 0 ? formatDateValue($row['date_expiration']) : '–') ?></td>
      <td><div class="badges"><?php foreach (Medicament::badges($row) as [$label, $tone]): ?><?= badge($label, $tone) ?><?php endforeach ?></div></td>
      <td><div class="row-actions">
        <?php if ($user->can('stocks.voir')): ?><a class="btn btn-icon" href="<?= h(url('stocks', ['medicament' => $row['id']])) ?>" aria-label="Voir les lots de <?= h($row['nom']) ?>" title="Lots"><?= icon('box-seam') ?></a><?php endif ?>
        <?php if ($user->can('medicaments.gerer')): ?><a class="btn btn-icon" href="<?= h(url('medicaments', ['action' => 'edit', 'id' => $row['id']])) ?>" aria-label="Modifier <?= h($row['nom']) ?>" title="Modifier"><?= icon('pencil-square') ?></a><?php endif ?>
        <?php if ($user->can('medicaments.supprimer')): ?><form method="post" action="<?= h(url('medicaments', ['action' => 'delete', 'id' => $row['id']])) ?>" data-confirm="Supprimer « <?= h($row['nom']) ?> » et ses lots ?" data-confirm-label="Supprimer"><?= csrfField() ?><button class="btn btn-icon danger" aria-label="Supprimer <?= h($row['nom']) ?>" title="Supprimer"><?= icon('trash') ?></button></form><?php endif ?>
      </div></td></tr><?php endforeach ?></tbody>
  </table></div>
  <?= View::partial('composants/pagination', ['list' => $list]) ?>
  <?php endif ?>
</section>
