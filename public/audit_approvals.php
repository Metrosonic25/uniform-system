<?php
// Staff Audit Approvals (v6) - fixes paths + no r.item_id dependency
$APP_ROOT = realpath(__DIR__ . '/..');

require_once $APP_ROOT . '/config.php';
require_once $APP_ROOT . '/includes/db.php';
require_once $APP_ROOT . '/includes/functions.php';
require_once $APP_ROOT . '/includes/site_settings.php';

require_login();

$page_title = "Audit Approvals";

// --- local helpers (avoid collisions) ---
function aafc_is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function aafc_is_get(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET'; }
function aafc_get(string $k, $d=null) { return $_GET[$k] ?? $d; }
function aafc_h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$msg = '';
$err = '';

// Resolve item by request (name + size)
function aafc_find_item_for_request(PDO $pdo, string $name, ?string $size): ?array {
  $name = trim($name);
  $size = $size !== null ? trim($size) : null;

  if ($name === '') return null;

  if ($size === null || $size === '') {
    $st = $pdo->prepare("SELECT id, stock_qty, name, size FROM items WHERE name = ? AND (size IS NULL OR size = '') LIMIT 1");
    $st->execute([$name]);
  } else {
    $st = $pdo->prepare("SELECT id, stock_qty, name, size FROM items WHERE name = ? AND size = ? LIMIT 1");
    $st->execute([$name, $size]);
  }

  $row = $st->fetch(PDO::FETCH_ASSOC);
  return $row ?: null;
}

// Approve
if (aafc_is_get() && aafc_get('approve')) {
  $rid = (int)aafc_get('approve', 0);

  try {
    $rq = $pdo->prepare("SELECT * FROM requests WHERE id = ? LIMIT 1");
    $rq->execute([$rid]);
    $r = $rq->fetch(PDO::FETCH_ASSOC);

    if (!$r) {
      $err = "Request not found.";
    } elseif (($r['status'] ?? '') !== 'pending') {
      $err = "This request is not pending.";
    } elseif (!empty($r['requester_email'])) {
      $err = "This is not an audit row (it looks like a public request).";
    } else {
      $cadet_id = (int)($r['cadet_id'] ?? 0);
      $itemName = (string)($r['item_name'] ?? '');
      $size     = $r['size'] ?? null;
      $qty      = max(1, (int)($r['qty'] ?? 1));

      $item = aafc_find_item_for_request($pdo, $itemName, $size !== null ? (string)$size : null);

      if (!$item) {
        $err = "Cannot approve: item not found in stock for this name/size.";
      } else {
        $item_id = (int)$item['id'];

        // decrement stock (don’t go below 0)
        $pdo->prepare("UPDATE items SET stock_qty = GREATEST(stock_qty - ?, 0) WHERE id = ?")
            ->execute([$qty, $item_id]);

        // insert issue
        $pdo->prepare("INSERT INTO issues (cadet_id, item_id, size_label, qty, issued_at) VALUES (?, ?, ?, ?, NOW())")
            ->execute([$cadet_id, $item_id, (($size !== null && $size !== '') ? $size : null), $qty]);

        // mark approved
        $pdo->prepare("UPDATE requests SET status='approved', updated_at=NOW() WHERE id = ?")
            ->execute([$rid]);

        $msg = "Approved: issued item + stock updated.";
      }
    }
  } catch (Exception $e) {
    $err = "Approve failed: " . $e->getMessage();
  }
}

// Reject
if (aafc_is_get() && aafc_get('reject')) {
  $rid = (int)aafc_get('reject', 0);
  try {
    $pdo->prepare("UPDATE requests SET status='rejected', updated_at=NOW() WHERE id = ?")
        ->execute([$rid]);
    $msg = "Rejected.";
  } catch (Exception $e) {
    $err = "Reject failed: " . $e->getMessage();
  }
}

// Delete
if (aafc_is_get() && aafc_get('delete')) {
  $rid = (int)aafc_get('delete', 0);
  try {
    $pdo->prepare("DELETE FROM requests WHERE id = ?")
        ->execute([$rid]);
    $msg = "Deleted.";
  } catch (Exception $e) {
    $err = "Delete failed: " . $e->getMessage();
  }
}

// List pending audits (requester_email NULL/blank)
$stmt = $pdo->query("
  SELECT
    r.id,
    r.cadet_id,
    r.item_name,
    r.size,
    r.qty,
    r.notes,
    r.created_at,
    c.name AS cadet_name,
    it.id AS resolved_item_id,
    it.stock_qty AS stock_qty
  FROM requests r
  JOIN cadets c ON c.id = r.cadet_id
  LEFT JOIN items it
    ON it.name = r.item_name
   AND (
        ((r.size IS NULL OR r.size = '') AND (it.size IS NULL OR it.size = ''))
        OR
        ((r.size IS NOT NULL AND r.size <> '') AND it.size = r.size)
       )
  WHERE r.status = 'pending'
    AND (r.requester_email IS NULL OR r.requester_email = '')
  ORDER BY r.created_at DESC
");

$rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

require_once $APP_ROOT . '/public/_layout_header.php';
?>

<div class="container-xxl py-4">
  <div class="d-flex align-items-center justify-content-between mb-3">
    <div>
      <h1 class="h3 mb-0">Audit Approvals</h1>
      <div class="text-muted small">Approve audit items to issue them and decrement stock.</div>
    </div>
  </div>

  <?php if ($msg): ?>
    <div class="alert alert-success"><?= aafc_h($msg) ?></div>
  <?php endif; ?>
  <?php if ($err): ?>
    <div class="alert alert-danger"><?= aafc_h($err) ?></div>
  <?php endif; ?>

  <div class="card shadow-sm">
    <div class="card-body">
      <?php if (!$rows): ?>
        <div class="text-muted">No pending audit items.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table align-middle">
            <thead>
              <tr class="text-muted">
                <th style="width:170px;">Date</th>
                <th>Cadet</th>
                <th>Item</th>
                <th style="width:120px;">Size</th>
                <th style="width:80px;">Qty</th>
                <th style="width:120px;">Stock</th>
                <th>Notes</th>
                <th style="width:240px;">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $r): ?>
                <tr>
                  <td><?= aafc_h($r['created_at'] ?? '') ?></td>
                  <td>
                    <?= aafc_h($r['cadet_name'] ?? '') ?><br>
                    <span class="text-muted small">ID: <?= (int)$r['cadet_id'] ?></span>
                  </td>
                  <td><?= aafc_h($r['item_name'] ?? '') ?></td>
                  <td><?= aafc_h($r['size'] ?? '') ?></td>
                  <td><?= (int)($r['qty'] ?? 1) ?></td>
                  <td>
                    <?php if (!empty($r['resolved_item_id'])): ?>
                      <?php $sq = (int)($r['stock_qty'] ?? 0); ?>
                      <span class="badge <?= ($sq > 0) ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $sq ?></span>
                    <?php else: ?>
                      <span class="badge text-bg-warning">Not found</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-muted"><?= aafc_h($r['notes'] ?? '') ?></td>
                  <td>
                    <div class="d-flex gap-2 flex-wrap">
                      <a class="btn btn-sm btn-primary"
                         href="<?= BASE_URL ?>/audit_approvals.php?approve=<?= (int)$r['id'] ?>"
                         onclick="return confirm('Approve and issue this item?');">
                        Approve
                      </a>
                      <a class="btn btn-sm btn-outline-secondary"
                         href="<?= BASE_URL ?>/audit_approvals.php?reject=<?= (int)$r['id'] ?>"
                         onclick="return confirm('Reject this audit?');">
                        Reject
                      </a>
                      <a class="btn btn-sm btn-outline-danger"
                         href="<?= BASE_URL ?>/audit_approvals.php?delete=<?= (int)$r['id'] ?>"
                         onclick="return confirm('Delete this audit record?');">
                        Delete
                      </a>
                      <a class="btn btn-sm btn-outline-primary"
                         href="<?= BASE_URL ?>/cadets/view.php?id=<?= (int)$r['cadet_id'] ?>">
                        View cadet
                      </a>
                    </div>
                    <?php if (empty($r['resolved_item_id'])): ?>
                      <div class="text-muted small mt-1">Fix: ensure item name + size exactly match stock.</div>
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