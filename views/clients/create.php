<div class="row">
  <div class="col-lg-7">
    <div class="content-card">
      <div class="card-head">
        <h5><i class="bi bi-person-plus me-2"></i>Ajouter un client</h5>
      </div>
      <div class="card-body-custom">
        <div class="form-section-title">Informations du client</div>
        <form method="POST" action="index.php?page=clients&action=create">
          <div class="mb-3">
            <label class="form-label">Nom <span class="text-danger">*</span></label>
            <input type="text" name="nom" class="form-control" value="<?= h($old['nom']) ?>" required>
          </div>
          <div class="mb-4">
            <label class="form-label">T&eacute;l&eacute;phone <span class="text-danger">*</span></label>
            <input type="text" name="telephone" class="form-control" value="<?= h($old['telephone']) ?>" required>
          </div>
          <div class="d-flex gap-2">
            <button type="submit" class="btn-primary-custom">
              <i class="bi bi-floppy"></i> Enregistrer
            </button>
            <a href="index.php?page=clients" class="btn-secondary-custom">
              <i class="bi bi-x-lg"></i> Annuler
            </a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
