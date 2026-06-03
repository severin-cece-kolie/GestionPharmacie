<div class="row g-4">
  <div class="col-lg-6">
    <div class="content-card">
      <div class="card-head">
        <h5><i class="bi bi-calendar-x me-2"></i>M&eacute;dicaments expir&eacute;s</h5>
      </div>
      <div class="card-body-custom p-0">
        <?php if (empty($expires)): ?>
          <div class="empty-state">
            <i class="bi bi-inbox"></i>
            <p>Aucun produit expir&eacute;.</p>
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="custom-table">
              <thead>
                <tr>
                  <th>Nom</th>
                  <th>Quantit&eacute;</th>
                  <th>Expiration</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($expires as $item): ?>
                  <tr>
                    <td><?= h($item['nom']) ?></td>
                    <td><?= h($item['quantite']) ?></td>
                    <td><?= h(formatDateValue($item['date_expiration'])) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="content-card">
      <div class="card-head">
        <h5><i class="bi bi-calendar-event me-2"></i>M&eacute;dicaments bient&ocirc;t expir&eacute;s</h5>
      </div>
      <div class="card-body-custom p-0">
        <?php if (empty($bientotExpires)): ?>
          <div class="empty-state">
            <i class="bi bi-inbox"></i>
            <p>Aucun produit bient&ocirc;t expir&eacute;.</p>
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="custom-table">
              <thead>
                <tr>
                  <th>Nom</th>
                  <th>Quantit&eacute;</th>
                  <th>Expiration</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($bientotExpires as $item): ?>
                  <tr>
                    <td><?= h($item['nom']) ?></td>
                    <td><?= h($item['quantite']) ?></td>
                    <td><?= h(formatDateValue($item['date_expiration'])) ?></td>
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
