<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card blue">
      <div class="stat-icon blue"><i class="bi bi-capsule"></i></div>
      <div>
        <div class="stat-label">Total m&eacute;dicaments</div>
        <div class="stat-value"><?= h($stats['total_medicaments']) ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card gold">
      <div class="stat-icon gold"><i class="bi bi-people"></i></div>
      <div>
        <div class="stat-label">Total clients</div>
        <div class="stat-value"><?= h($stats['total_clients']) ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card green">
      <div class="stat-icon green"><i class="bi bi-receipt"></i></div>
      <div>
        <div class="stat-label">Total ventes</div>
        <div class="stat-value"><?= h($stats['total_ventes']) ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card red">
      <div class="stat-icon red"><i class="bi bi-cash-stack"></i></div>
      <div>
        <div class="stat-label">Recettes totales</div>
        <div class="stat-value"><?= h(formatMoney($stats['recettes_totales'])) ?></div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-4">
    <div class="stat-card red">
      <div class="stat-icon red"><i class="bi bi-calendar-x"></i></div>
      <div>
        <div class="stat-label">Produits expir&eacute;s</div>
        <div class="stat-value"><?= h($stats['produits_expires']) ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-4">
    <div class="stat-card gold">
      <div class="stat-icon gold"><i class="bi bi-calendar-event"></i></div>
      <div>
        <div class="stat-label">Bient&ocirc;t expir&eacute;s</div>
        <div class="stat-value"><?= h($stats['produits_bientot_expires']) ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-4">
    <div class="stat-card blue">
      <div class="stat-icon blue"><i class="bi bi-box-seam"></i></div>
      <div>
        <div class="stat-label">Stock faible</div>
        <div class="stat-value"><?= h($stats['stock_faible']) ?></div>
      </div>
    </div>
  </div>
</div>

<div class="content-card">
  <div class="card-head">
    <h5><i class="bi bi-bar-chart me-2"></i>M&eacute;dicaments les plus vendus</h5>
    <a href="index.php?page=statistiques" class="btn-secondary-custom">
      <i class="bi bi-arrow-right"></i> Voir les statistiques
    </a>
  </div>
  <div class="card-body-custom p-0">
    <?php if (empty($topMedicaments)): ?>
      <div class="empty-state">
        <i class="bi bi-inbox"></i>
        <p>Aucune vente enregistr&eacute;e pour le moment.</p>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="custom-table">
          <thead>
            <tr>
              <th>M&eacute;dicament</th>
              <th>Quantit&eacute; vendue</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($topMedicaments as $medicament): ?>
              <tr>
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
