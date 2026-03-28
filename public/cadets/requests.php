<?php
require_once __DIR__ . '/_cadet_common.php';

$cadetId = (int)(cad_get('cadet_id', 0) ?: cad_get('id', 0));
if ($cadetId <= 0) { http_response_code(400); die('Missing cadet id.'); }
[$cadet, $requestCount, $pendingAuditCount, $issuedCount] = cad_cadet_context($pdo, $cadetId);

$msg = ''; $err = '';
if (cad_is_post() && isset($_POST['request_submit']) && cad_table_exists($pdo, 'requests')) {
  $itemName = trim((string)cad_post('item_name', ''));
  $size = trim((string)cad_post('size', ''));
  $qty = max(1, (int)cad_post('qty', 1));
  $notes = trim((string)cad_post('notes', ''));
  $requester = trim((string)cad_post('requester_email', 'manual-request'));
  if ($itemName === '') {
    $err = 'Request item name is required.';
  } else {
    try {
      $sql = "INSERT INTO requests (cadet_id, item_name, size, qty, status, created_at, notes, requester_email) VALUES (?, ?, ?, ?, 'pending', NOW(), ?, ?)";
      $st = $pdo->prepare($sql);
      $st->execute([$cadetId, $itemName, ($size !== '' ? $size : null), $qty, ($notes !== '' ? $notes : null), $requester]);
      $msg = 'Request submitted.';
      $requestCount++;
    } catch (Exception $e) { $err = 'Error submitting request: ' . $e->getMessage(); }
  }
}

$rows = [];
if (cad_table_exists($pdo, 'requests')) {
  $st = $pdo->prepare("SELECT id, item_name, COALESCE(size,'') AS size, COALESCE(qty,1) AS qty, COALESCE(status,'pending') AS status, created_at, notes, COALESCE(requester_email,'') AS requester_email FROM requests WHERE cadet_id = ? ORDER BY created_at DESC, id DESC");
  $st->execute([$cadetId]);
  $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

$page_title = 'Cadet Requests';
require_once $APP_ROOT . '/public/_layout_header.php';
cad_page_header('Requests', $cadetId, $cadet, $requestCount, $pendingAuditCount, $issuedCount);
?>
<?php if ($msg): ?><div class="container-xxl"><div class="alert alert-success"><?= cad_h($msg) ?></div></div><?php endif; ?>
<?php if ($err): ?><div class="container-xxl"><div class="alert alert-danger"><?= cad_h($err) ?></div></div><?php endif; ?>
<div class="container-xxl pb-4">
  <div class="row g-4">
    <div class="col-12 col-xl-4">
      <div class="card shadow-sm">
        <div class="card-body">
          <h2 class="h5 mb-3">Submit Request</h2>
          <form method="post" class="row g-3">
            <input type="hidden" name="request_submit" value="1">
            <div class="col-12">
              <label class="form-label">Item</label>
              <input class="form-control" name="item_name" placeholder="Must match Items name" required>
            </div>
            <div class="col-6">
              <label class="form-label">Size</label>
              <input class="form-control" name="size" placeholder="e.g. 39S / 90R / 28R">
            </div>
            <div class="col-6">
              <label class="form-label">Qty</label>
              <input class="form-control" type="number" min="1" name="qty" value="1">
            </div>
            <div class="col-12">
              <label class="form-label">Requested By</label>
              <input class="form-control" name="requester_email" placeholder="staff@unit.local" value="manual-request">
            </div>
            <div class="col-12">
              <label class="form-label">Notes</label>
              <input class="form-control" name="notes" placeholder="Optional notes">
            </div>
            <div class="col-12"><button class="btn btn-primary" type="submit">Submit Request</button></div>
          </form>
        </div>
      </div>
    </div>
    <div class="col-12 col-xl-8">
      <div class="card shadow-sm">
        <div class="card-body">
          <h2 class="h5 mb-3">Request History</h2>
          <?php if (!$rows): ?>
            <div class="text-muted">No request records found.</div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table align-middle">
                <thead><tr class="text-muted"><th>Date</th><th>Item</th><th>Size</th><th>Qty</th><th>Status</th><th>Requested By</th><th>Notes</th></tr></thead>
                <tbody>
                  <?php foreach ($rows as $r): ?>
                    <tr>
                      <td><?= cad_h($r['created_at']) ?></td>
                      <td><?= cad_h($r['item_name']) ?></td>
                      <td><?= cad_h($r['size']) ?></td>
                      <td><?= (int)$r['qty'] ?></td>
                      <td><span class="badge text-bg-<?= cad_status_badge((string)$r['status']) ?>"><?= cad_h(ucfirst((string)$r['status'])) ?></span></td>
                      <td><?= cad_h($r['requester_email']) ?></td>
                      <td class="text-muted"><?= cad_h($r['notes']) ?></td>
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