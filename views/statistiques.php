<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-4">
    <div class="stat-card green">
      <div class="stat-icon green"><i class="bi bi-cash-stack"></i></div>
      <div>
        <div class="stat-label">Recettes</div>
        <div class="stat-value"><?= h(formatMoney($recettes)) ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-4">
    <div class="stat-card red">
      <div class="stat-icon red"><i class="bi bi-calendar-x"></i></div>
      <div>
        <div class="stat-label">Produits expir&eacute;s</div>
        <div class="stat-value"><?= h($produitsStats['expires']) ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-4">
    <div class="stat-card gold">
      <div class="stat-icon gold"><i class="bi bi-calendar-event"></i></div>
      <div>
        <div class="stat-label">Bient&ocirc;t expir&eacute;s</div>
        <div class="stat-value"><?= h($produitsStats['bientot_expires']) ?></div>
      </div>
    </div>
  </div>
</div>

<div class="content-card">
  <div class="card-head">
    <h5><i class="bi bi-trophy me-2"></i>M&eacute;dicaments les plus vendus</h5>
  </div>
  <div class="card-body-custom p-0">
    <?php if (empty($plusVendus)): ?>
      <div class="empty-state">
        <i class="bi bi-inbox"></i>
        <p>Aucune vente enregistr&eacute;e.</p>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="custom-table">
          <thead>
            <tr>
              <th>#</th>
              <th>M&eacute;dicament</th>
              <th>Quantit&eacute; vendue</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($plusVendus as $index => $medicament): ?>
              <tr>
                <td><?= h($index + 1) ?></td>
                <td><?= h($medicament['nom']) ?></td>
                <td><span class="status-badge info"><?= h($medicament['total_vendu']) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
