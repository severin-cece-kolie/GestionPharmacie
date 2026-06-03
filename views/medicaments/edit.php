<div class="row">
  <div class="col-lg-7">
    <div class="content-card">
      <div class="card-head">
        <h5><i class="bi bi-pencil-square me-2"></i>Modifier le m&eacute;dicament</h5>
      </div>
      <div class="card-body-custom">
        <div class="form-section-title">Informations &agrave; modifier</div>
        <form method="POST" action="index.php?page=medicaments&action=edit&id=<?= h($medicament['id']) ?>">
          <div class="mb-3">
            <label class="form-label">Nom <span class="text-danger">*</span></label>
            <input type="text" name="nom" class="form-control" value="<?= h($old['nom']) ?>" required>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label">Prix <span class="text-danger">*</span></label>
              <input type="number" name="prix" class="form-control" value="<?= h($old['prix']) ?>" min="0" step="0.01" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Quantit&eacute; <span class="text-danger">*</span></label>
              <input type="number" name="quantite" class="form-control" value="<?= h($old['quantite']) ?>" min="0" required>
            </div>
          </div>
          <div class="mb-4">
            <label class="form-label">Date d'expiration <span class="text-danger">*</span></label>
            <input type="date" name="date_expiration" class="form-control" value="<?= h($old['date_expiration']) ?>" required>
          </div>
          <div class="d-flex gap-2">
            <button type="submit" class="btn-primary-custom">
              <i class="bi bi-floppy"></i> Mettre &agrave; jour
            </button>
            <a href="index.php?page=medicaments" class="btn-secondary-custom">
              <i class="bi bi-x-lg"></i> Annuler
            </a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
