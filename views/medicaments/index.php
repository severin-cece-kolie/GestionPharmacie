<div class="content-card">
  <div class="card-head">
    <h5><i class="bi bi-capsule me-2"></i>Liste des m&eacute;dicaments</h5>
    <a href="index.php?page=medicaments&action=create" class="btn-primary-custom">
      <i class="bi bi-plus-lg"></i> Ajouter
    </a>
  </div>
  <div class="card-body-custom">
    <form method="GET" class="row g-2 mb-3">
      <input type="hidden" name="page" value="medicaments">
      <div class="col-md-10">
        <input type="search" name="q" value="<?= h($keyword) ?>" class="form-control" placeholder="Rechercher un medicament par nom">
      </div>
      <div class="col-md-2 d-grid">
        <button class="btn-primary-custom justify-content-center" type="submit">
          <i class="bi bi-search"></i> Rechercher
        </button>
      </div>
    </form>
  </div>
  <div class="card-body-custom p-0">
    <?php if (empty($medicaments)): ?>
      <div class="empty-state">
        <i class="bi bi-inbox"></i>
        <p>Aucun m&eacute;dicament enregistr&eacute;.</p>
        <a href="index.php?page=medicaments&action=create" class="btn-primary-custom mt-3">
          <i class="bi bi-plus-lg"></i> Ajouter un m&eacute;dicament
        </a>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="custom-table">
          <thead>
            <tr>
              <th>#</th>
              <th>Nom</th>
              <th>Prix</th>
              <th>Quantit&eacute;</th>
              <th>Expiration</th>
              <th>Statut</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($medicaments as $medicament): ?>
              <?php
                $statut = $medicament['statut'] ?? 'disponible';
                $badgeClass = $statut === 'expire' ? 'danger' : ($statut === 'bientot' ? 'warning' : 'success');
                $statutLabel = $statut === 'expire' ? 'Expire' : ($statut === 'bientot' ? 'Bientot expire' : 'Disponible');
              ?>
              <tr>
                <td><?= h($medicament['id']) ?></td>
                <td><?= h($medicament['nom']) ?></td>
                <td><?= h(formatMoney($medicament['prix'])) ?></td>
                <td><?= h($medicament['quantite']) ?></td>
                <td><?= h(formatDateValue($medicament['date_expiration'])) ?></td>
                <td><span class="status-badge <?= $badgeClass ?>"><?= h($statutLabel) ?></span></td>
                <td>
                  <div class="d-flex gap-2">
                    <a class="btn-icon edit" title="Modifier" href="index.php?page=medicaments&action=edit&id=<?= h($medicament['id']) ?>">
                      <i class="bi bi-pencil-square"></i>
                    </a>
                    <a class="btn-icon delete" title="Supprimer" href="index.php?page=medicaments&action=delete&id=<?= h($medicament['id']) ?>" onclick="return confirm('Supprimer ce medicament ?')">
                      <i class="bi bi-trash"></i>
                    </a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
