<form method="POST" action="index.php?page=ventes&action=create" id="venteForm">
  <div class="row g-4">
    <div class="col-lg-5">
      <div class="content-card">
        <div class="card-head">
          <h5><i class="bi bi-receipt me-2"></i>Informations de la vente</h5>
        </div>
        <div class="card-body-custom">
          <div class="form-section-title">Client et paiement</div>
          <div class="mb-3">
            <label class="form-label">Client <span class="text-danger">*</span></label>
            <select name="client_id" class="form-select" required>
              <option value="">-- Choisir un client --</option>
              <?php foreach ($clients as $client): ?>
                <option value="<?= h($client['id']) ?>" <?= (string) $old['client_id'] === (string) $client['id'] ? 'selected' : '' ?>>
                  <?= h($client['nom']) ?> - <?= h($client['telephone']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Date de vente</label>
            <input type="text" class="form-control" value="Automatique a l'enregistrement" readonly>
          </div>
          <div class="mb-4">
            <label class="form-label">Montant pay&eacute; <span class="text-danger">*</span></label>
            <input type="number" name="montant_paye" id="montantPaye" class="form-control" value="<?= h($old['montant_paye']) ?>" min="0" step="0.01" required>
          </div>
          <div class="alert-custom alert-info-custom mb-0">
            <i class="bi bi-info-circle-fill"></i>
            Le prix unitaire est repris depuis la table des m&eacute;dicaments.
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-7">
      <div class="content-card">
        <div class="card-head">
          <h5><i class="bi bi-capsule me-2"></i>M&eacute;dicaments vendus</h5>
          <span class="status-badge info">Total estim&eacute; : <span id="totalVente">0 GNF</span></span>
        </div>
        <div class="card-body-custom p-0">
          <?php if (empty($medicaments)): ?>
            <div class="empty-state">
              <i class="bi bi-inbox"></i>
              <p>Aucun m&eacute;dicament disponible.</p>
            </div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="custom-table">
                <thead>
                  <tr>
                    <th>Choix</th>
                    <th>M&eacute;dicament</th>
                    <th>Prix</th>
                    <th>Stock</th>
                    <th>Expiration</th>
                    <th>Quantit&eacute;</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($medicaments as $medicament): ?>
                    <?php
                      $id = (string) $medicament['id'];
                      $checked = in_array($id, array_map('strval', $old['medicaments']), true);
                      $quantite = $old['quantites'][$id] ?? '';
                      $isExpire = ($medicament['statut'] ?? '') === 'expire';
                    ?>
                    <tr>
                      <td>
                        <input
                          class="form-check-input medicament-check"
                          type="checkbox"
                          name="medicaments[]"
                          value="<?= h($id) ?>"
                          data-prix="<?= h($medicament['prix']) ?>"
                          <?= $checked ? 'checked' : '' ?>
                          <?= $isExpire ? 'disabled' : '' ?>
                        >
                      </td>
                      <td>
                        <?= h($medicament['nom']) ?>
                        <?php if ($isExpire): ?>
                          <span class="status-badge danger ms-2">Expire</span>
                        <?php endif; ?>
                      </td>
                      <td><?= h(formatMoney($medicament['prix'])) ?></td>
                      <td><?= h($medicament['quantite']) ?></td>
                      <td><?= h(formatDateValue($medicament['date_expiration'])) ?></td>
                      <td style="min-width: 110px;">
                        <input
                          type="number"
                          name="quantites[<?= h($id) ?>]"
                          class="form-control quantite-input"
                          min="1"
                          value="<?= h($quantite) ?>"
                          data-med-id="<?= h($id) ?>"
                          <?= $isExpire ? 'disabled' : '' ?>
                        >
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
        <div class="card-body-custom">
          <div class="d-flex gap-2">
            <button type="submit" class="btn-primary-custom">
              <i class="bi bi-floppy"></i> Enregistrer
            </button>
            <a href="index.php?page=ventes" class="btn-secondary-custom">
              <i class="bi bi-x-lg"></i> Annuler
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</form>

<script>
  function formatGnf(value) {
    return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(value) + ' GNF';
  }

  function updateTotalVente() {
    let total = 0;
    document.querySelectorAll('.medicament-check').forEach(function (checkbox) {
      if (!checkbox.checked) {
        return;
      }

      const input = document.querySelector('.quantite-input[data-med-id="' + checkbox.value + '"]');
      const quantite = parseInt(input && input.value ? input.value : '0', 10);
      const prix = parseFloat(checkbox.dataset.prix || '0');
      if (quantite > 0) {
        total += quantite * prix;
      }
    });
    document.getElementById('totalVente').textContent = formatGnf(total);

    const montantPaye = document.getElementById('montantPaye');
    if (montantPaye) {
      montantPaye.value = total > 0 ? total.toFixed(2) : '';
      montantPaye.max = total.toFixed(2);
    }
  }

  document.querySelectorAll('.medicament-check, .quantite-input').forEach(function (element) {
    element.addEventListener('input', updateTotalVente);
    element.addEventListener('change', updateTotalVente);
  });

  updateTotalVente();
</script>
