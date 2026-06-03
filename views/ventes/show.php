<div class="row g-4">
  <div class="col-lg-4">
    <div class="content-card">
      <div class="card-head">
        <h5><i class="bi bi-info-circle me-2"></i>Vente #<?= h($vente['id']) ?></h5>
      </div>
      <div class="card-body-custom">
        <div class="mb-3">
          <div class="stat-label">Client</div>
          <div class="fw-bold"><?= h($vente['client_nom']) ?></div>
          <div class="text-muted small"><?= h($vente['client_telephone']) ?></div>
        </div>
        <div class="mb-3">
          <div class="stat-label">Date</div>
          <div class="fw-bold"><?= h(formatDateTimeValue($vente['date_vente'])) ?></div>
        </div>
        <div class="mb-3">
          <div class="stat-label">Total vente</div>
          <div class="stat-value"><?= h(formatMoney($total)) ?></div>
        </div>
        <div class="mb-4">
          <div class="stat-label">Montant pay&eacute;</div>
          <div class="fw-bold"><?= h(formatMoney($vente['montant_paye'])) ?></div>
        </div>
        <div class="mb-4">
          <div class="stat-label">Reste &agrave; payer</div>
          <div class="fw-bold"><?= h(formatMoney($reste)) ?></div>
        </div>
        <div class="mb-4">
          <div class="stat-label">Statut de paiement</div>
          <span class="status-badge <?= h($statutPaiement['class']) ?>"><?= h($statutPaiement['label']) ?></span>
        </div>
        <div class="d-flex gap-2 flex-wrap">
          <a href="index.php?page=ventes" class="btn-secondary-custom">
            <i class="bi bi-arrow-left"></i> Retour
          </a>
          <?php if ($reste > 0): ?>
            <a href="index.php?page=ventes&action=regler&id=<?= h($vente['id']) ?>" class="btn-primary-custom">
              <i class="bi bi-cash-coin"></i> Regler le reste
            </a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="content-card">
      <div class="card-head">
        <h5><i class="bi bi-capsule me-2"></i>M&eacute;dicaments vendus</h5>
      </div>
      <div class="card-body-custom p-0">
        <?php if (empty($details)): ?>
          <div class="empty-state">
            <i class="bi bi-inbox"></i>
            <p>Aucun m&eacute;dicament pour cette vente.</p>
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="custom-table">
              <thead>
                <tr>
                  <th>M&eacute;dicament</th>
                  <th>Quantit&eacute;</th>
                  <th>Prix unitaire</th>
                  <th>Total ligne</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($details as $detail): ?>
                  <tr>
                    <td><?= h($detail['medicament_nom']) ?></td>
                    <td><?= h($detail['quantite']) ?></td>
                    <td><?= h(formatMoney($detail['prix_unitaire'])) ?></td>
                    <td><?= h(formatMoney($detail['total_ligne'])) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
