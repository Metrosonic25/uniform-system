<?php
// Cadet Profile (v6) - consistent UI with site layout + audit + recommendations
$APP_ROOT = realpath(__DIR__ . '/../../');
require_once $APP_ROOT . '/config.php';
require_once $APP_ROOT . '/includes/db.php';
require_once $APP_ROOT . '/includes/functions.php';
require_once $APP_ROOT . '/includes/site_settings.php';

require_login();

$page_title = "Cadet Profile";

// ----------------------- helpers (NO function names that might already exist) -----------------------
function aafc_is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function aafc_is_get(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET'; }
function aafc_get(string $k, $default=null) { return $_GET[$k] ?? $default; }
function aafc_post(string $k, $default=null) { return $_POST[$k] ?? $default; }
function aafc_h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function aafc_sanitize($s): string { return trim((string)$s); }
function aafc_num_or_null($v) {
  if ($v === null) return null;
  $v = trim((string)$v);
  if ($v === '') return null;
  // allow floats like 8.5
  if (!is_numeric($v)) return null;
  return (float)$v;
}

// ----------------------- load cadet -----------------------
$id = (int) aafc_get('id', 0);
if ($id <= 0) {
  http_response_code(400);
  echo "Missing cadet id.";
  exit;
}

$cadetStmt = $pdo->prepare("SELECT * FROM cadets WHERE id = ? LIMIT 1");
$cadetStmt->execute([$id]);
$cadet = $cadetStmt->fetch(PDO::FETCH_ASSOC);
if (!$cadet) {
  http_response_code(404);
  echo "Cadet not found.";
  exit;
}

// measurements (numeric only)
$head      = aafc_num_or_null($cadet['head'] ?? null);
$cbw       = aafc_num_or_null($cadet['cbw'] ?? null);
$chest     = aafc_num_or_null($cadet['chest'] ?? null);
$waist     = aafc_num_or_null($cadet['waist'] ?? null);
$inseam    = aafc_num_or_null($cadet['inseam'] ?? null);
$shoe_size = aafc_num_or_null($cadet['shoe_size'] ?? null);

$msg = '';
$err = '';

// ----------------------- audit actions (requests table) -----------------------
// We treat "audit" as requests rows for this cadet where requester_email IS NULL/blank
// Status enum: pending / approved / rejected

if (aafc_is_get() && aafc_get('approve_audit')) {
  $rid = (int)aafc_get('approve_audit');
  try {
    $rq = $pdo->prepare("SELECT * FROM requests WHERE id = ? AND cadet_id = ? LIMIT 1");
    $rq->execute([$rid, $id]);
    $req = $rq->fetch(PDO::FETCH_ASSOC);

    if (!$req) {
      $err = "Audit request not found.";
    } elseif (($req['status'] ?? '') !== 'pending') {
      $err = "This audit is not pending.";
    } else {
      $itemName  = trim((string)($req['item_name'] ?? ''));
      $sizeLabel = trim((string)($req['size'] ?? ''));
      $qty       = max(1, (int)($req['qty'] ?? 1));

      // find matching item row
      if ($sizeLabel !== '') {
        $it = $pdo->prepare("SELECT id, stock_qty FROM items WHERE name = ? AND size = ? LIMIT 1");
        $it->execute([$itemName, $sizeLabel]);
      } else {
        $it = $pdo->prepare("SELECT id, stock_qty FROM items WHERE name = ? AND (size IS NULL OR size = '') LIMIT 1");
        $it->execute([$itemName]);
      }
      $item = $it->fetch(PDO::FETCH_ASSOC);

      if (!$item) {
        $err = "Cannot approve: item not found in Items (name/size mismatch).";
      } else {
        $itemId = (int)$item['id'];

        // decrement stock (never below zero)
        $pdo->prepare("UPDATE items SET stock_qty = GREATEST(stock_qty - ?, 0) WHERE id = ?")
            ->execute([$qty, $itemId]);

        // insert into issues
        $pdo->prepare("INSERT INTO issues (cadet_id, item_id, size_label, qty, issued_at) VALUES (?, ?, ?, ?, NOW())")
            ->execute([$id, $itemId, ($sizeLabel !== '' ? $sizeLabel : null), $qty]);

        // mark request approved
        $pdo->prepare("UPDATE requests SET status='approved', updated_at=NOW() WHERE id = ?")
            ->execute([$rid]);

        $msg = "Audit approved and issued (stock updated).";
      }
    }
  } catch (Exception $e) {
    $err = "Error approving audit: " . $e->getMessage();
  }
}

if (aafc_is_get() && aafc_get('reject_audit')) {
  $rid = (int)aafc_get('reject_audit');
  try {
    $pdo->prepare("UPDATE requests SET status='rejected', updated_at=NOW() WHERE id = ? AND cadet_id = ?")
        ->execute([$rid, $id]);
    $msg = "Audit rejected.";
  } catch (Exception $e) {
    $err = "Error rejecting audit: " . $e->getMessage();
  }
}

if (aafc_is_get() && aafc_get('delete_audit')) {
  $rid = (int)aafc_get('delete_audit');
  try {
    $pdo->prepare("DELETE FROM requests WHERE id = ? AND cadet_id = ?")
        ->execute([$rid, $id]);
    $msg = "Audit deleted.";
  } catch (Exception $e) {
    $err = "Error deleting audit: " . $e->getMessage();
  }
}

if (aafc_is_post() && isset($_POST['audit_submit'])) {
  $itemName  = aafc_sanitize(aafc_post('audit_item_name', ''));
  $sizeLabel = aafc_sanitize(aafc_post('audit_size', ''));
  $qty       = max(1, (int)aafc_post('audit_qty', 1));
  $notes     = aafc_sanitize(aafc_post('audit_notes', ''));

  if ($itemName === '') {
    $err = "Audit item name is required.";
  } else {
    try {
      // insert as pending audit (requester_email blank)
      $stmt = $pdo->prepare("
        INSERT INTO requests (cadet_id, item_name, size, qty, status, created_at, notes, requester_email)
        VALUES (?, ?, ?, ?, 'pending', NOW(), ?, NULL)
      ");
      $stmt->execute([$id, $itemName, ($sizeLabel !== '' ? $sizeLabel : null), $qty, ($notes !== '' ? $notes : null)]);
      $msg = "Audit submitted for approval.";
    } catch (Exception $e) {
      $err = "Error submitting audit: " . $e->getMessage();
    }
  }
}

// ----------------------- get pending audits for display -----------------------
$auditStmt = $pdo->prepare("
  SELECT id, item_name, size, qty, notes, created_at
  FROM requests
  WHERE cadet_id = ?
    AND status = 'pending'
    AND (requester_email IS NULL OR requester_email = '')
  ORDER BY created_at DESC
");
$auditStmt->execute([$id]);
$pendingAudits = $auditStmt->fetchAll(PDO::FETCH_ASSOC);
$pendingCount  = is_array($pendingAudits) ? count($pendingAudits) : 0;

// ----------------------- recommendations (size_map) -----------------------
function aafc_map_for(PDO $pdo, string $measurement, $value): array {
  if ($value === null) return [];
  $val = (float)$value;
  // size_map ranges are ints, but support floats by comparing against the float directly
  $st = $pdo->prepare("
    SELECT sm.uniform_item, sm.size_label, sm.item_id
    FROM size_map sm
    WHERE sm.measurement = ?
      AND ? >= sm.range_min
      AND ? <= sm.range_max
    ORDER BY sm.uniform_item ASC
  ");
  $st->execute([$measurement, $val, $val]);
  return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

$maps = array_merge(
  aafc_map_for($pdo, 'cbw', $cbw),
  aafc_map_for($pdo, 'chest', $chest),
  aafc_map_for($pdo, 'waist', $waist),
  aafc_map_for($pdo, 'inseam', $inseam),
  aafc_map_for($pdo, 'head', $head),
  aafc_map_for($pdo, 'shoe_size', $shoe_size)
);

// dedupe by uniform_item + size_label (so multiple sizes of same item can still show if needed)
$seen = [];
$recommendations = [];

foreach ($maps as $m) {
  $uniformItem = trim((string)($m['uniform_item'] ?? ''));
  if ($uniformItem === '') continue;

  $sizeLabel = trim((string)($m['size_label'] ?? ''));
  $key = strtolower($uniformItem . '|' . $sizeLabel);
  if (isset($seen[$key])) continue;
  $seen[$key] = true;

  $itemId = (int)($m['item_id'] ?? 0);
  $stockQty = 0;

  if ($itemId > 0) {
    $it = $pdo->prepare("SELECT stock_qty, name, size FROM items WHERE id = ? LIMIT 1");
    $it->execute([$itemId]);
    $row = $it->fetch(PDO::FETCH_ASSOC);
    if ($row) {
      $stockQty = (int)$row['stock_qty'];
      // prefer DB values if mapping didn't store size_label / uniform_item
      if ($uniformItem === '' && !empty($row['name'])) $uniformItem = (string)$row['name'];
      if ($sizeLabel === '' && !empty($row['size'])) $sizeLabel = (string)$row['size'];
    }
  } else {
    // resolve via name + size
    if ($sizeLabel !== '') {
      $it = $pdo->prepare("SELECT id, stock_qty FROM items WHERE name = ? AND size = ? LIMIT 1");
      $it->execute([$uniformItem, $sizeLabel]);
    } else {
      $it = $pdo->prepare("SELECT id, stock_qty FROM items WHERE name = ? LIMIT 1");
      $it->execute([$uniformItem]);
    }
    $row = $it->fetch(PDO::FETCH_ASSOC);
    if ($row) {
      $itemId = (int)$row['id'];
      $stockQty = (int)$row['stock_qty'];
    }
  }

  $recommendations[] = [
    'uniform_item' => $uniformItem,
    'size_label'   => $sizeLabel,
    'item_id'      => $itemId,
    'stock_qty'    => $stockQty
  ];
}

// ----------------------- issued uniforms (issues table) -----------------------
$issued = []; // <-- IMPORTANT: default so count() never crashes

try {
  $issuedStmt = $pdo->prepare("
    SELECT i.id, i.size_label, i.qty, i.issued_at, i.returned_at,
           it.name AS item_name
    FROM issues i
    JOIN items it ON it.id = i.item_id
    WHERE i.cadet_id = ?
    ORDER BY i.issued_at DESC
  ");
  $issuedStmt->execute([$id]);
  $issued = $issuedStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {
  // keep page working even if table missing / query issue
  $issued = [];
}


// ----------------------- page render -----------------------
require_once $APP_ROOT . '/public/_layout_header.php';
?>

<div class="container-xxl py-4">
  <div class="d-flex align-items-center justify-content-between mb-3">
    <div>
      <h1 class="h3 mb-0">Cadet Profile</h1>
      <div class="text-muted small">Manage issued items, audits, and recommendations.</div>
    </div>

  <?php if ($msg): ?>
    <div class="alert alert-success"><?= aafc_h($msg) ?></div>
  <?php endif; ?>
  <?php if ($err): ?>
    <div class="alert alert-danger"><?= aafc_h($err) ?></div>
  <?php endif; ?>

  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <div class="row g-3 align-items-center">
        <div class="col-12 col-md-2 text-center">
          <?php
            $img = trim((string)($cadet['profile_image'] ?? ''));
            $imgUrl = ($img !== '') ? (BASE_URL . '/' . ltrim($img, '/')) : '';
          ?>
          <?php if ($imgUrl): ?>
            <img src="<?= aafc_h($imgUrl) ?>" alt="Profile" class="rounded-3 border" style="width:90px;height:90px;object-fit:cover;">
          <?php else: ?>
            <div class="rounded-3 border bg-light d-inline-flex align-items-center justify-content-center" style="width:90px;height:90px;">
              <i class="bi bi-person-circle fs-1 text-secondary"></i>
            </div>
          <?php endif; ?>
        </div>

        <div class="col-12 col-md-5">
          <div class="fw-semibold fs-5"><?= aafc_h($cadet['name'] ?? '') ?></div>
          <div class="text-muted">
            <span class="me-3"><strong>Rank:</strong> <?= aafc_h($cadet['rank'] ?? '') ?></span>
            <span><strong>Cadet ID:</strong> <?= aafc_h($cadet['cadet_id'] ?? '') ?></span>
          </div>
          <div class="mt-3 d-flex gap-2 flex-wrap">
            <a class="btn btn-primary" href="<?= BASE_URL ?>/cadets/edit.php?id=<?= (int)$id ?>"><i class="bi bi-pencil"></i> Edit</a>
            <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/cadets/list.php">Back to Cadets</a>
            <a class="btn btn-outline-primary" href="<?= BASE_URL ?>/reports/cadet_issue.php?cadet_id=<?= (int)$id ?>"><i class="bi bi-printer"></i> Print Issue Report</a>
          </div>
        </div>

        <div class="col-12 col-md-5">
          <div class="row g-2 small">
            <div class="col-6"><strong>Head:</strong> <?= $head !== null ? aafc_h($head) : '' ?></div>
            <div class="col-6"><strong>CBW:</strong> <?= $cbw !== null ? aafc_h($cbw) : '' ?></div>
            <div class="col-6"><strong>Chest:</strong> <?= $chest !== null ? aafc_h($chest) : '' ?></div>
            <div class="col-6"><strong>Waist:</strong> <?= $waist !== null ? aafc_h($waist) : '' ?></div>
            <div class="col-6"><strong>Inseam:</strong> <?= $inseam !== null ? aafc_h($inseam) : '' ?></div>
            <div class="col-6"><strong>Shoe Size:</strong> <?= $shoe_size !== null ? aafc_h($shoe_size) : '' ?></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Uniform Audit -->
  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <div class="d-flex align-items-start justify-content-between mb-2">
        <div>
          <h2 class="h5 mb-1">Uniform Audit <span class="text-muted">(Pending Approval)</span></h2>
          <div class="text-muted small">Staff can record items a cadet already has. Approve to add to issued and decrement stock.</div>
        </div>
        <span class="badge rounded-pill text-bg-primary"><?= (int)$pendingCount ?> pending</span>
      </div>

      <?php if ($pendingCount === 0): ?>
        <div class="text-muted">No pending audit items for this cadet.</div>
      <?php else: ?>
        <div class="table-responsive mt-3">
          <table class="table align-middle">
            <thead>
              <tr class="text-muted">
                <th style="width:170px;">Date</th>
                <th>Item</th>
                <th style="width:110px;">Size</th>
                <th style="width:80px;">Qty</th>
                <th>Notes</th>
                <th style="width:220px;">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($pendingAudits as $a): ?>
                <tr>
                  <td><?= aafc_h($a['created_at'] ?? '') ?></td>
                  <td><?= aafc_h($a['item_name'] ?? '') ?></td>
                  <td><?= aafc_h($a['size'] ?? '') ?></td>
                  <td><?= (int)($a['qty'] ?? 1) ?></td>
                  <td class="text-muted"><?= aafc_h($a['notes'] ?? '') ?></td>
                  <td>
                    <div class="d-flex gap-2 flex-wrap">
                      <a class="btn btn-sm btn-primary" href="?id=<?= (int)$id ?>&approve_audit=<?= (int)$a['id'] ?>" onclick="return confirm('Approve this audit and issue the item (stock will decrement)?');">Approve</a>
                      <a class="btn btn-sm btn-outline-secondary" href="?id=<?= (int)$id ?>&reject_audit=<?= (int)$a['id'] ?>" onclick="return confirm('Reject this audit?');">Reject</a>
                      <a class="btn btn-sm btn-outline-danger" href="?id=<?= (int)$id ?>&delete_audit=<?= (int)$a['id'] ?>" onclick="return confirm('Delete this audit record?');">Delete</a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>

      <hr class="my-4">

      <h3 class="h6">Submit an Audit Item</h3>
      <form method="post" class="row g-3 mt-1">
        <input type="hidden" name="audit_submit" value="1">
        <div class="col-12 col-md-6">
          <label class="form-label">Item (must match Items name)</label>
          <input class="form-control" name="audit_item_name" placeholder="e.g., SD Shirt, Men's, Slim Fit, L/S AAFC" required>
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label">Size</label>
          <input class="form-control" name="audit_size" placeholder="e.g., 37R">
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label">Qty</label>
          <input class="form-control" type="number" name="audit_qty" min="1" value="1">
        </div>
        <div class="col-12">
          <label class="form-label">Notes</label>
          <input class="form-control" name="audit_notes" placeholder="Optional notes (e.g., already has item but not recorded)">
        </div>
        <div class="col-12">
          <button class="btn btn-primary"><i class="bi bi-send"></i> Submit for Approval</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Recommended sizes -->
  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <h2 class="h5 mb-1">Recommended Uniform Sizes</h2>
      <div class="text-muted small mb-3">Based on current measurements and your size_map.</div>

      <?php if (count($recommendations) === 0): ?>
        <div class="alert alert-warning mb-0">
          No recommendations found. Check your <code>size_map</code> entries (measurement + ranges) for this cadet’s values.
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table align-middle">
            <thead>
              <tr class="text-muted">
                <th>Item</th>
                <th style="width:140px;">Size</th>
                <th style="width:120px;">In Stock</th>
                <th style="width:240px;">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recommendations as $r): ?>
                <tr>
                  <td><?= aafc_h($r['uniform_item']) ?></td>
                  <td><?= aafc_h($r['size_label']) ?></td>
                  <td>
                    <?php if ((int)$r['stock_qty'] > 0): ?>
                      <span class="badge text-bg-success"><?= (int)$r['stock_qty'] ?></span>
                    <?php else: ?>
                      <span class="badge text-bg-secondary">0</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ((int)$r['item_id'] > 0): ?>
                      <form class="d-flex gap-2" method="post" action="<?= BASE_URL ?>/issues/create.php">
                        <input type="hidden" name="cadet_id" value="<?= (int)$id ?>">
                        <input type="hidden" name="item_id" value="<?= (int)$r['item_id'] ?>">
                        <input type="hidden" name="size_label" value="<?= aafc_h($r['size_label']) ?>">
                        <input class="form-control form-control-sm" type="number" name="qty" min="1" value="1" style="max-width:90px;">
                        <button class="btn btn-sm btn-primary" <?= ((int)$r['stock_qty'] <= 0) ? 'disabled' : '' ?>>
                          <i class="bi bi-box-arrow-in-down"></i> Issue Uniform
                        </button>
                      </form>
                      <div class="text-muted small mt-1">Issues from stock (disables if none in stock).</div>
                    <?php else: ?>
                      <span class="text-muted">Item not found in stock list.</span>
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

  <!-- Issued -->
  <div class="card shadow-sm mb-5">
    <div class="card-body">
      <h2 class="h5 mb-3">Issued Uniforms</h2>

      <?php if (count($issued) === 0): ?>
        <div class="text-muted">No issued items recorded for this cadet.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table align-middle">
            <thead>
              <tr class="text-muted">
                <th style="width:170px;">Date</th>
                <th>Item</th>
                <th style="width:120px;">Size</th>
                <th style="width:80px;">Qty</th>
                <th style="width:120px;">Status</th>
                <th style="width:140px;">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($issued as $it): ?>
                <?php $status = (!empty($it['returned_at'])) ? 'Returned' : 'Issued'; ?>
                <tr>
                  <td><?= aafc_h($it['issued_at'] ?? '') ?></td>
                  <td><?= aafc_h($it['item_name'] ?? '') ?></td>
                  <td><?= aafc_h($it['size_label'] ?? '') ?></td>
                  <td><?= (int)($it['qty'] ?? 1) ?></td>
                  <td>
                    <?php if ($status === 'Returned'): ?>
                      <span class="badge rounded-pill text-bg-secondary">Returned</span>
                    <?php else: ?>
                      <span class="badge rounded-pill text-bg-primary">Issued</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if (empty($it['returned_at'])): ?>
                      <form method="post" action="<?= BASE_URL ?>/issues/return.php"
                            onsubmit="return confirm('Return this item to stock?');" style="display:inline;">
                        <input type="hidden" name="issue_id" value="<?= (int)$it['id'] ?>">
                        <input type="hidden" name="cadet_id" value="<?= (int)$id ?>">
                        <button class="btn btn-sm btn-warning" type="submit">
                          <i class="bi bi-arrow-counterclockwise"></i> Return
                        </button>
                      </form>
                    <?php else: ?>
                      <span class="badge rounded-pill text-bg-secondary">Returned</span>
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
