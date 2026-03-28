<?php
require_once __DIR__ . '/_cadet_common.php';

$cadetId = (int)(cad_get('id', 0) ?: cad_get('cadet_id', 0));
if ($cadetId <= 0) { http_response_code(400); die('Missing cadet id.'); }
[$cadet, $requestCount, $pendingAuditCount, $issuedCount] = cad_cadet_context($pdo, $cadetId);
$recommendations = cad_recommendations($pdo, $cadet);
$readiness = cad_readiness($pdo, $cadet, $recommendations);
$issuedRows = cad_issued_rows($pdo, $cadetId);

$page_title = 'Cadet Profile';
require_once $APP_ROOT . '/public/_layout_header.php';

cad_page_header('Cadet Overview', $cadetId, $cadet, $requestCount, $pendingAuditCount, $issuedCount);

$cadetName = cad_cadet_name($cadet);
$img = trim((string)($cadet['profile_image'] ?? $cadet['profile_photo'] ?? $cadet['photo'] ?? ''));
$imgUrl = ($img !== '') ? (BASE_URL . '/' . ltrim($img, '/')) : '';
$head = cad_num_or_null($cadet['head'] ?? null);
$cbw = cad_num_or_null($cadet['cbw'] ?? null);
$chest = cad_num_or_null($cadet['chest'] ?? null);
$waist = cad_num_or_null($cadet['waist'] ?? null);
$inseam = cad_num_or_null($cadet['inseam'] ?? null);
$shoe = cad_num_or_null($cadet['shoe_size'] ?? $cadet['shoe'] ?? null);
$neck = cad_num_or_null($cadet['neck'] ?? null);
$height = cad_num_or_null($cadet['height'] ?? $cadet['height_cm'] ?? null);
?>
<div class="card shadow-sm mb-4">
  <div class="card-body">
    <div class="row g-4 align-items-center">
      <div class="col-12 col-lg-7">
        <div class="d-flex gap-3 align-items-center">
          <div>
            <?php if ($imgUrl): ?>
              <img src="<?= cad_h($imgUrl) ?>" class="rounded-3 border" style="width:96px;height:96px;object-fit:cover;" alt="Profile photo">
            <?php else: ?>
              <div class="rounded-3 border bg-light d-inline-flex align-items-center justify-content-center" style="width:96px;height:96px;">
                <i class="bi bi-person-circle fs-1 text-secondary"></i>
              </div>
            <?php endif; ?>
          </div>
          <div>
            <div class="fs-4 fw-semibold"><?= cad_h($cadetName) ?></div>
            <div class="text-muted">Rank: <?= cad_h($cadet['rank'] ?? '') ?> • Cadet ID: <?= cad_h($cadet['cadet_id'] ?? '') ?></div>
            <div class="text-muted mt-1">Gender: <?= cad_h($cadet['gender'] ?? $cadet['sex'] ?? '—') ?></div>
            <div class="d-flex gap-2 flex-wrap mt-3">
              <a class="btn btn-primary" href="<?= BASE_URL ?>/cadets/edit.php?id=<?= (int)$cadetId ?>">Edit Profile</a>
              <a class="btn btn-outline-primary" href="<?= BASE_URL ?>/reports/cadet_issue.php?cadet_id=<?= (int)$cadetId ?>">Print Issue Report</a>
            </div>
          </div>
        </div>
      </div>
      <div class="col-12 col-lg-5">
        <div class="card border-0 bg-light">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <h2 class="h5 mb-0">Uniform Readiness</h2>
              <span class="fw-semibold text-primary"><?= (int)$readiness['percent'] ?>%</span>
            </div>
            <div class="progress" style="height:14px;">
              <div class="progress-bar" role="progressbar" style="width: <?= (int)$readiness['percent'] ?>%;" aria-valuenow="<?= (int)$readiness['percent'] ?>" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
            <div class="small text-muted mt-2"><?= cad_h($readiness['label']) ?></div>
            <div class="row text-center mt-3 g-2">
              <div class="col-4"><div class="border rounded-3 p-2 bg-white"><div class="small text-muted">Required</div><div class="fs-5 fw-semibold"><?= (int)$readiness['required'] ?></div></div></div>
              <div class="col-4"><div class="border rounded-3 p-2 bg-white"><div class="small text-muted">Issued</div><div class="fs-5 fw-semibold"><?= (int)$readiness['issued'] ?></div></div></div>
              <div class="col-4"><div class="border rounded-3 p-2 bg-white"><div class="small text-muted">Missing</div><div class="fs-5 fw-semibold"><?= (int)$readiness['missing'] ?></div></div></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="row g-3 mt-1">
      <div class="col-6 col-xl-3"><div class="card bg-light border-0"><div class="card-body"><div class="text-muted small">Pending Requests</div><div class="fs-4 fw-semibold"><?= (int)$requestCount ?></div></div></div></div>
      <div class="col-6 col-xl-3"><div class="card bg-light border-0"><div class="card-body"><div class="text-muted small">Pending Audits</div><div class="fs-4 fw-semibold"><?= (int)$pendingAuditCount ?></div></div></div></div>
      <div class="col-6 col-xl-3"><div class="card bg-light border-0"><div class="card-body"><div class="text-muted small">Issued Items</div><div class="fs-4 fw-semibold"><?= (int)$issuedCount ?></div></div></div></div>
      <div class="col-6 col-xl-3"><div class="card bg-light border-0"><div class="card-body"><div class="text-muted small">Recommendations</div><div class="fs-4 fw-semibold"><?= count($recommendations) ?></div></div></div></div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-12 col-xl-4">
    <div class="card shadow-sm mb-4">
      <div class="card-body">
        <h2 class="h5 mb-3">Measurements</h2>
        <div class="row g-2 small">
          <div class="col-6"><strong>Head:</strong> <?= $head !== null ? cad_h($head) : '—' ?></div>
          <div class="col-6"><strong>CBW:</strong> <?= $cbw !== null ? cad_h($cbw) : '—' ?></div>
          <div class="col-6"><strong>Chest:</strong> <?= $chest !== null ? cad_h($chest) : '—' ?></div>
          <div class="col-6"><strong>Waist:</strong> <?= $waist !== null ? cad_h($waist) : '—' ?></div>
          <div class="col-6"><strong>Inseam:</strong> <?= $inseam !== null ? cad_h($inseam) . ' cm' : '—' ?></div>
          <div class="col-6"><strong>Shoe:</strong> <?= $shoe !== null ? cad_h($shoe) : '—' ?></div>
          <div class="col-6"><strong>Neck:</strong> <?= $neck !== null ? cad_h($neck) : '—' ?></div>
          <div class="col-6"><strong>Height:</strong> <?= $height !== null ? cad_h($height) . ' cm' : '—' ?></div>
        </div>
        <hr>
        <div class="small text-muted">
          <div><strong>Shirt length:</strong> <?= ($cbw !== null || $height !== null) ? cad_h(cad_cbw_code($cbw, $height)) : '—' ?></div>
          <div><strong>Coat length:</strong> <?= $height !== null ? cad_h(cad_height_code($height)) : '—' ?></div>
          <div><strong>Trouser length:</strong> <?= $inseam !== null ? cad_h(cad_inseam_code($inseam)) : '—' ?></div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-body">
        <h2 class="h5 mb-3">Latest Issued Items</h2>
        <?php if (!$issuedRows): ?>
          <div class="text-muted">No issued items recorded.</div>
        <?php else: ?>
          <div class="list-group list-group-flush">
            <?php foreach (array_slice($issuedRows, 0, 5) as $row): ?>
              <div class="list-group-item px-0">
                <div class="fw-semibold"><?= cad_h($row['item_name'] ?? '') ?></div>
                <div class="small text-muted">Size <?= cad_h($row['size_label'] ?? '') ?> • Qty <?= (int)($row['qty'] ?? 1) ?></div>
              </div>
            <?php endforeach; ?>
          </div>
          <a class="btn btn-outline-success mt-3" href="<?= BASE_URL ?>/cadets/issued.php?cadet_id=<?= (int)$cadetId ?>">Open Issued Page</a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-12 col-xl-8">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
          <div>
            <h2 class="h5 mb-1">Recommended Uniform Sizes</h2>
            <div class="text-muted small">Only missing items appear here. Already issued items move to the Issued page.</div>
          </div>
          <div class="d-flex gap-2 flex-wrap">
            <a class="btn btn-outline-primary btn-sm" href="<?= BASE_URL ?>/cadets/requests.php?cadet_id=<?= (int)$cadetId ?>">Open Requests</a>
            <a class="btn btn-outline-warning btn-sm" href="<?= BASE_URL ?>/cadets/audits.php?cadet_id=<?= (int)$cadetId ?>">Open Audits</a>
          </div>
        </div>

        <?php if (!$recommendations): ?>
          <div class="alert alert-success mb-0">No missing recommendations. This cadet looks fully kitted out.</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table align-middle">
              <thead>
                <tr class="text-muted">
                  <th>Item</th>
                  <th style="width:120px;">Recommended</th>
                  <th style="width:120px;">Stock Size</th>
                  <th style="width:100px;">Stock</th>
                  <th style="width:240px;">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($recommendations as $r): ?>
                  <tr>
                    <td>
                      <div class="fw-semibold"><?= cad_h($r['uniform_item']) ?></div>
                      <?php if (!empty($r['closest_note'])): ?><div class="small text-muted"><?= cad_h($r['closest_note']) ?></div><?php endif; ?>
                    </td>
                    <td><?= cad_h($r['calculated_size'] ?: $r['size_label']) ?></td>
                    <td><?= cad_h($r['size_label']) ?></td>
                    <td><span class="badge text-bg-secondary"><?= (int)$r['stock_qty'] ?></span></td>
                    <td>
                      <?php if ((int)$r['item_id'] > 0): ?>
                        <form class="d-flex gap-2" method="post" action="<?= BASE_URL ?>/issues/create.php">
                          <input type="hidden" name="cadet_id" value="<?= (int)$cadetId ?>">
                          <input type="hidden" name="item_id" value="<?= (int)$r['item_id'] ?>">
                          <input type="hidden" name="size_label" value="<?= cad_h($r['size_label']) ?>">
                          <input class="form-control form-control-sm" type="number" name="qty" min="1" value="1" style="max-width:90px;">
                          <button class="btn btn-sm btn-primary" <?= ((int)$r['stock_qty'] <= 0) ? 'disabled' : '' ?> type="submit">Issue</button>
                        </form>
                      <?php else: ?>
                        <span class="text-muted small">Item not found in stock list.</span>
                      <?php endif; ?>
                    </td>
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
</div>
<?php require_once $APP_ROOT . '/public/_layout_footer.php'; ?>