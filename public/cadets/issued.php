<?php
require_once __DIR__ . '/_cadet_common.php';

$cadetId = (int)(cad_get('cadet_id', 0) ?: cad_get('id', 0));
if ($cadetId <= 0) { http_response_code(400); die('Missing cadet id.'); }
[$cadet, $requestCount, $pendingAuditCount, $issuedCount] = cad_cadet_context($pdo, $cadetId);
$rows = cad_issued_rows($pdo, $cadetId);
$page_title = 'Issued Items';
require_once $APP_ROOT . '/public/_layout_header.php';
cad_page_header('Issued Items', $cadetId, $cadet, $requestCount, $pendingAuditCount, $issuedCount);
?>
<div class="container-xxl pb-4">
  <div class="card shadow-sm">
    <div class="card-body">
      <h2 class="h5 mb-3">Issued Item History</h2>
      <?php if (!$rows): ?>
        <div class="text-muted">No issued items recorded for this cadet.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table align-middle">
            <thead><tr class="text-muted"><th>Date</th><th>Item</th><th>Size</th><th>Qty</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($rows as $row): $returned = !empty($row['returned_at']); ?>
                <tr>
                  <td><?= cad_h($row['issued_at'] ?? '') ?></td>
                  <td><?= cad_h($row['item_name'] ?? '') ?></td>
                  <td><?= cad_h($row['size_label'] ?? '') ?></td>
                  <td><?= (int)($row['qty'] ?? 1) ?></td>
                  <td><span class="badge text-bg-<?= $returned ? 'secondary' : 'success' ?>"><?= $returned ? 'Returned' : 'Issued' ?></span></td>
                  <td>
                    <?php if (!$returned): ?>
                      <form method="post" action="<?= BASE_URL ?>/issues/return.php" onsubmit="return confirm('Return this item to stock?');" style="display:inline;">
                        <input type="hidden" name="issue_id" value="<?= (int)$row['id'] ?>">
                        <input type="hidden" name="cadet_id" value="<?= (int)$cadetId ?>">
                        <button class="btn btn-sm btn-warning" type="submit">Return</button>
                      </form>
                    <?php else: ?>
                      <span class="text-muted small">Returned</span>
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
<?php require_once $APP_ROOT . '/public/_layout_footer.php'; ?>