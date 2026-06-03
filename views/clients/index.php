<div class="content-card">
  <div class="card-head">
    <h5><i class="bi bi-people me-2"></i>Liste des clients</h5>
    <a href="index.php?page=clients&action=create" class="btn-primary-custom">
      <i class="bi bi-plus-lg"></i> Ajouter
    </a>
  </div>
  <div class="card-body-custom">
    <form method="GET" class="row g-2 mb-3">
      <input type="hidden" name="page" value="clients">
      <div class="col-md-10">
        <input type="search" name="q" value="<?= h($keyword) ?>" class="form-control" placeholder="Rechercher par nom ou telephone">
      </div>
      <div class="col-md-2 d-grid">
        <button class="btn-primary-custom justify-content-center" type="submit">
          <i class="bi bi-search"></i> Rechercher
        </button>
      </div>
    </form>
  </div>
  <div class="card-body-custom p-0">
    <?php if (empty($clients)): ?>
      <div class="empty-state">
        <i class="bi bi-inbox"></i>
        <p>Aucun client enregistr&eacute;.</p>
        <a href="index.php?page=clients&action=create" class="btn-primary-custom mt-3">
          <i class="bi bi-plus-lg"></i> Ajouter un client
        </a>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="custom-table">
          <thead>
            <tr>
              <th>#</th>
              <th>Nom</th>
              <th>T&eacute;l&eacute;phone</th>
              <th>Ventes</th>
              <th>Derni&egrave;re vente</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($clients as $client): ?>
              <tr>
                <td><?= h($client['id']) ?></td>
                <td><?= h($client['nom']) ?></td>
                <td><?= h($client['telephone']) ?></td>
                <td><span class="status-badge info"><?= h($client['total_ventes']) ?></span></td>
                <td><?= $client['derniere_vente'] ? h(formatDateTimeValue($client['derniere_vente'])) : '-' ?></td>
                <td>
                  <div class="d-flex gap-2">
                    <a class="btn-icon edit" title="Modifier" href="index.php?page=clients&action=edit&id=<?= h($client['id']) ?>">
                      <i class="bi bi-pencil-square"></i>
                    </a>
                    <a class="btn-icon delete" title="Supprimer" href="index.php?page=clients&action=delete&id=<?= h($client['id']) ?>" onclick="return confirm('Supprimer ce client ?')">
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
