<div class="row">
  <div class="col-lg-7">
    <div class="content-card">
      <div class="card-head">
        <h5><i class="bi bi-cash-coin me-2"></i>Regler le reste de la vente #<?= h($vente['id']) ?></h5>
      </div>
      <div class="card-body-custom">
        <div class="form-section-title">Paiement complementaire</div>

        <div class="row g-3 mb-4">
          <div class="col-md-4">
            <div class="stat-card blue">
              <div>
                <div class="stat-label">Total vente</div>
                <div class="stat-value"><?= h(formatMoney($total)) ?></div>
              </div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="stat-card green">
              <div>
                <div class="stat-label">Deja paye</div>
                <div class="stat-value"><?= h(formatMoney($montantPaye)) ?></div>
              </div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="stat-card gold">
              <div>
                <div class="stat-label">Reste</div>
                <div class="stat-value"><?= h(formatMoney($reste)) ?></div>
              </div>
            </div>
          </div>
        </div>

        <form method="POST" action="index.php?page=ventes&action=regler&id=<?= h($vente['id']) ?>">
          <div class="mb-4">
            <label class="form-label">Montant complementaire <span class="text-danger">*</span></label>
            <input
              type="number"
              name="montant_complementaire"
              class="form-control"
              value="<?= h($old['montant_complementaire']) ?>"
              min="0.01"
              max="<?= h($reste) ?>"
              step="0.01"
              required
            >
          </div>
          <div class="d-flex gap-2">
            <button type="submit" class="btn-primary-custom">
              <i class="bi bi-floppy"></i> Enregistrer le paiement
            </button>
            <a href="index.php?page=ventes&action=show&id=<?= h($vente['id']) ?>" class="btn-secondary-custom">
              <i class="bi bi-x-lg"></i> Annuler
            </a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
