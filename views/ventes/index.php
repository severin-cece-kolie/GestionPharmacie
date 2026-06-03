<div class="content-card">
  <div class="card-head">
    <h5><i class="bi bi-receipt me-2"></i>Liste des ventes</h5>
    <a href="index.php?page=ventes&action=create" class="btn-primary-custom">
      <i class="bi bi-plus-lg"></i> Enregistrer une vente
    </a>
  </div>
  <div class="card-body-custom p-0">
    <?php if (empty($ventes)): ?>
      <div class="empty-state">
        <i class="bi bi-inbox"></i>
        <p>Aucune vente enregistr&eacute;e.</p>
        <a href="index.php?page=ventes&action=create" class="btn-primary-custom mt-3">
          <i class="bi bi-plus-lg"></i> Enregistrer une vente
        </a>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="custom-table">
          <thead>
            <tr>
              <th>#</th>
              <th>Client</th>
              <th>Date</th>
              <th>Total vente</th>
              <th>Montant pay&eacute;</th>
              <th>Reste &agrave; payer</th>
              <th>Statut</th>
              <th>M&eacute;dicaments vendus</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($ventes as $vente): ?>
              <?php
                $totalVente = (float) $vente['total_vente'];
                $montantPaye = (float) $vente['montant_paye'];
                $reste = max(0, $totalVente - $montantPaye);

                if ($montantPaye >= $totalVente) {
                    $statutLabel = 'Payee';
                    $statutClass = 'success';
                } elseif ($montantPaye > 0) {
                    $statutLabel = 'Partielle';
                    $statutClass = 'warning';
                } else {
                    $statutLabel = 'Non payee';
                    $statutClass = 'danger';
                }
              ?>
              <tr>
                <td><?= h($vente['id']) ?></td>
                <td><?= h($vente['client_nom']) ?></td>
                <td><?= h(formatDateTimeValue($vente['date_vente'])) ?></td>
                <td><?= h(formatMoney($vente['total_vente'])) ?></td>
                <td><?= h(formatMoney($vente['montant_paye'])) ?></td>
                <td><?= h(formatMoney($reste)) ?></td>
                <td><span class="status-badge <?= h($statutClass) ?>"><?= h($statutLabel) ?></span></td>
                <td><span class="status-badge info"><?= h($vente['nombre_medicaments']) ?></span></td>
                <td>
                  <div class="d-flex gap-2">
                    <a class="btn-icon view" title="Voir" href="index.php?page=ventes&action=show&id=<?= h($vente['id']) ?>">
                      <i class="bi bi-eye"></i>
                    </a>
                    <?php if ($reste > 0): ?>
                      <a class="btn-icon edit" title="Regler le reste" href="index.php?page=ventes&action=regler&id=<?= h($vente['id']) ?>">
                        <i class="bi bi-cash-coin"></i>
                      </a>
                    <?php endif; ?>
                    <a class="btn-icon delete" title="Supprimer" href="index.php?page=ventes&action=delete&id=<?= h($vente['id']) ?>" onclick="return confirm('Supprimer cette vente et remettre le stock ?')">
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
