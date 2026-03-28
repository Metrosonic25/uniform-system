<?php
require_once __DIR__ . '/_cadet_common.php';

$cadetId = (int)(cad_get('cadet_id', 0) ?: cad_get('id', 0));
if ($cadetId <= 0) { http_response_code(400); die('Missing cadet id.'); }
[$cadet, $requestCount, $pendingAuditCount, $issuedCount] = cad_cadet_context($pdo, $cadetId);

$msg = ''; $err = '';
if (!cad_table_exists($pdo, 'audits')) {
  $err = 'The audits table does not exist yet. Run the install SQL first.';
}

if (cad_is_post() && isset($_POST['audit_submit']) && cad_table_exists($pdo, 'audits')) {
  $itemName = trim((string)cad_post('item_name', ''));
  $size = trim((string)cad_post('size', ''));
  $qty = max(1, (int)cad_post('qty', 1));
  $notes = trim((string)cad_post('notes', ''));
  if ($itemName === '') {
    $err = 'Audit item name is required.';
  } else {
    try {
      $st = $pdo->prepare("INSERT INTO audits (cadet_id, item_name, size, qty, notes, status, created_at) VALUES (?, ?, ?, ?, ?, 'pending', NOW())");
      $st->execute([$cadetId, $itemName, ($size !== '' ? $size : null), $qty, ($notes !== '' ? $notes : null)]);
      $msg = 'Audit submitted for approval.';
      $pendingAuditCount++;
    } catch (Exception $e) { $err = 'Error submitting audit: ' . $e->getMessage(); }
  }
}

if (cad_table_exists($pdo, 'audits')) {
  if (cad_get('approve')) {
    $auditId = (int)cad_get('approve');
    try {
      $st = $pdo->prepare('SELECT * FROM audits WHERE id = ? AND cadet_id = ? LIMIT 1');
      $st->execute([$auditId, $cadetId]);
      $audit = $st->fetch(PDO::FETCH_ASSOC);
      if (!$audit) { $err = 'Audit record not found.'; }
      elseif (($audit['status'] ?? '') !== 'pending') { $err = 'This audit is not pending.'; }
      else {
        $stock = cad_find_stock($pdo, trim((string)$audit['item_name']), trim((string)($audit['size'] ?? '')));
        if (!$stock) {
          $err = 'Cannot approve: item not found in stock list.';
        } else {
          $itemId = (int)$stock['id'];
          $qty = max(1, (int)($audit['qty'] ?? 1));
          $pdo->prepare('UPDATE items SET stock_qty = GREATEST(stock_qty - ?, 0) WHERE id = ?')->execute([$qty, $itemId]);
          $issueSql = cad_has_returned_at($pdo) ? 'INSERT INTO issues (cadet_id, item_id, size_label, qty, issued_at) VALUES (?, ?, ?, ?, NOW())' : 'INSERT INTO issues (cadet_id, item_id, size_label, qty, issued_at) VALUES (?, ?, ?, ?, NOW())';
          $pdo->prepare($issueSql)->execute([$cadetId, $itemId, ($audit['size'] ?? $stock['size'] ?? null), $qty]);
          $pdo->prepare("UPDATE audits SET status = 'approved' WHERE id = ?")->execute([$auditId]);
          $msg = 'Audit approved and item issued.';
          $pendingAuditCount = max(0, $pendingAuditCount - 1);
          $issuedCount++;
        }
      }
    } catch (Exception $e) { $err = 'Error approving audit: ' . $e->getMessage(); }
  }
  if (cad_get('reject')) {
    $auditId = (int)cad_get('reject');
    try { $pdo->prepare("UPDATE audits SET status = 'rejected' WHERE id = ? AND cadet_id = ?")->execute([$auditId, $cadetId]); $msg = 'Audit rejected.'; $pendingAuditCount = max(0, $pendingAuditCount - 1); }
    catch (Exception $e) { $err = 'Error rejecting audit: ' . $e->getMessage(); }
  }
}

$rows = [];
if (cad_table_exists($pdo, 'audits')) {
  $st = $pdo->prepare("SELECT id, item_name, COALESCE(size,'') AS size, COALESCE(qty,1) AS qty, COALESCE(status,'pending') AS status, notes, created_at FROM audits WHERE cadet_id = ? ORDER BY created_at DESC, id DESC");
  $st->execute([$cadetId]);
  $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

$page_title = 'Cadet Audits';
require_once $APP_ROOT . '/public/_layout_header.php';
cad_page_header('Audits', $cadetId, $cadet, $requestCount, $pendingAuditCount, $issuedCount);
?>
<?php if ($msg): ?><div class="container-xxl"><div class="alert alert-success"><?= cad_h($msg) ?></div></div><?php endif; ?>
<?php if ($err): ?><div class="container-xxl"><div class="alert alert-danger"><?= cad_h($err) ?></div></div><?php endif; ?>
<div class="container-xxl pb-4">
  <div class="row g-4">
    <div class="col-12 col-xl-4">
      <div class="card shadow-sm">
        <div class="card-body">
          <h2 class="h5 mb-3">Submit Audit Item</h2>
          <form method="post" class="row g-3">
            <input type="hidden" name="audit_submit" value="1">
            <div class="col-12"><label class="form-label">Item</label><input class="form-control" name="item_name" placeholder="Must match Items name" required></div>
            <div class="col-6"><label class="form-label">Size</label><input class="form-control" name="size" placeholder="e.g. 59 / 90R / 28R"></div>
            <div class="col-6"><label class="form-label">Qty</label><input class="form-control" type="number" min="1" name="qty" value="1"></div>
            <div class="col-12"><label class="form-label">Notes</label><input class="form-control" name="notes" placeholder="Optional notes"></div>
            <div class="col-12"><button class="btn btn-primary" type="submit">Submit Audit</button></div>
          </form>
        </div>
      </div>
    </div>
    <div class="col-12 col-xl-8">
      <div class="card shadow-sm">
        <div class="card-body">
          <h2 class="h5 mb-3">Audit History</h2>
          <?php if (!$rows): ?>
            <div class="text-muted">No audit records found.</div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table align-middle">
                <thead><tr class="text-muted"><th>Date</th><th>Item</th><th>Size</th><th>Qty</th><th>Status</th><th>Notes</th><th>Action</th></tr></thead>
                <tbody>
                  <?php foreach ($rows as $r): ?>
                    <tr>
                      <td><?= cad_h($r['created_at']) ?></td>
                      <td><?= cad_h($r['item_name']) ?></td>
                      <td><?= cad_h($r['size']) ?></td>
                      <td><?= (int)$r['qty'] ?></td>
                      <td><span class="badge text-bg-<?= cad_status_badge((string)$r['status']) ?>"><?= cad_h(ucfirst((string)$r['status'])) ?></span></td>
                      <td class="text-muted"><?= cad_h($r['notes']) ?></td>
                      <td>
                        <?php if (($r['status'] ?? '') === 'pending'): ?>
                          <div class="d-flex gap-2 flex-wrap">
                            <a class="btn btn-sm btn-primary" href="?cadet_id=<?= (int)$cadetId ?>&approve=<?= (int)$r['id'] ?>" onclick="return confirm('Approve this audit and issue the item?');">Approve</a>
                            <a class="btn btn-sm btn-outline-danger" href="?cadet_id=<?= (int)$cadetId ?>&reject=<?= (int)$r['id'] ?>" onclick="return confirm('Reject this audit?');">Reject</a>
                          </div>
                        <?php else: ?>
                          <span class="text-muted small">No action</span>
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