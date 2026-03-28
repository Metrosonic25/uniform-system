<?php
// public/cadets/view.php  (FULL REPLACE FILE)

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) session_start();

// ---------- ROOT + includes (fixes your require_once path issues) ----------
$ROOT = realpath(__DIR__ . '/../..'); // -> AAFC_Uniform_System_v6
if ($ROOT === false) { die("App root not found."); }

$DB_FILE = $ROOT . '/includes/db.php';
$FN_FILE = $ROOT . '/includes/functions.php';
$CFG_FILE = $ROOT . '/config.php';
$SET_FILE = $ROOT . '/includes/site_settings.php';

if (!file_exists($DB_FILE)) die("Missing includes/db.php at: " . htmlspecialchars($DB_FILE));
require_once $DB_FILE;

if (file_exists($FN_FILE)) require_once $FN_FILE;

// Provide safe helpers if your functions.php doesn't exist or doesn't define them
if (!function_exists('h')) {
  function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('sanitize')) {
  function sanitize($s): string { return trim((string)$s); }
}
if (!function_exists('is_post')) {
  function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
}
if (!function_exists('is_get')) {
  function is_get(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET'; }
}
if (!function_exists('get')) {
  function get(string $k, $default=null) { return $_GET[$k] ?? $default; }
}

if (file_exists($CFG_FILE)) require_once $CFG_FILE;
if (file_exists($SET_FILE)) require_once $SET_FILE;

// Fallbacks if not defined
if (!defined('BASE_URL')) define('BASE_URL', '');
$SITE_NAME = $SITE_NAME ?? 'AAFC Uniform System';
$SITE_LOGO = $SITE_LOGO ?? (BASE_URL . '/assets/logo.png');

// ---------- input ----------
$id = (int)(get('id', 0));
if ($id <= 0) { die("Missing cadet id."); }

// ---------- flash/messages ----------
$msg = '';
$err = '';

// ---------- load cadet ----------
$cadetStmt = $pdo->prepare("SELECT * FROM cadets WHERE id = ? LIMIT 1");
$cadetStmt->execute([$id]);
$cadet = $cadetStmt->fetch(PDO::FETCH_ASSOC);
if (!$cadet) { die("Cadet not found."); }

$name = $cadet['name'] ?? '';
$rank = $cadet['rank'] ?? '';
$head = $cadet['head'] ?? null;
$cbw = $cadet['cbw'] ?? null;
$chest = $cadet['chest'] ?? null;
$waist = $cadet['waist'] ?? null;
$inseam = $cadet['inseam'] ?? null;
$shoe_size = $cadet['shoe_size'] ?? null;
$profile_image = $cadet['profile_image'] ?? null;

// ---------- helpers ----------
function to_num($v) {
  if ($v === null) return null;
  $v = trim((string)$v);
  if ($v === '') return null;
  if (!is_numeric($v)) return null;
  return (float)$v;
}

function find_item_by_name_size(PDO $pdo, string $name, ?string $sizeLabel): ?array {
  $name = trim($name);
  $sizeLabel = $sizeLabel !== null ? trim($sizeLabel) : null;

  if ($name === '') return null;

  if ($sizeLabel !== null && $sizeLabel !== '') {
    $st = $pdo->prepare("SELECT id, stock_qty, name, size FROM items WHERE name = ? AND size = ? LIMIT 1");
    $st->execute([$name, $sizeLabel]);
    $r = $st->fetch(PDO::FETCH_ASSOC);
    if ($r) return $r;
  }

  // fallback: match by name only
  $st = $pdo->prepare("SELECT id, stock_qty, name, size FROM items WHERE name = ? LIMIT 1");
  $st->execute([$name]);
  $r = $st->fetch(PDO::FETCH_ASSOC);
  return $r ?: null;
}

function dec_stock(PDO $pdo, int $itemId, int $qty): void {
  $qty = max(0, $qty);
  $pdo->prepare("UPDATE items SET stock_qty = GREATEST(stock_qty - ?, 0) WHERE id = ?")->execute([$qty, $itemId]);
}
function inc_stock(PDO $pdo, int $itemId, int $qty): void {
  $qty = max(0, $qty);
  $pdo->prepare("UPDATE items SET stock_qty = stock_qty + ? WHERE id = ?")->execute([$qty, $itemId]);
}

// ---------- actions: return/delete issued ----------
if (is_get() && get('return_issue')) {
  $issueId = (int)get('return_issue');
  try {
    $st = $pdo->prepare("
      SELECT i.id, i.item_id, i.qty, i.returned_at
      FROM issues i
      WHERE i.id = ? AND i.cadet_id = ?
      LIMIT 1
    ");
    $st->execute([$issueId, $id]);
    $row = $st->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
      $err = "Issued item not found.";
    } elseif (!empty($row['returned_at'])) {
      $err = "That item is already returned.";
    } else {
      $pdo->prepare("UPDATE issues SET returned_at = NOW() WHERE id = ?")->execute([$issueId]);
      inc_stock($pdo, (int)$row['item_id'], (int)$row['qty']);
      $msg = "Item returned and stock updated.";
    }
  } catch (Exception $e) {
    $err = "Return failed: " . $e->getMessage();
  }
}

if (is_get() && get('delete_issue')) {
  $issueId = (int)get('delete_issue');
  try {
    $st = $pdo->prepare("
      SELECT i.id, i.item_id, i.qty, i.returned_at
      FROM issues i
      WHERE i.id = ? AND i.cadet_id = ?
      LIMIT 1
    ");
    $st->execute([$issueId, $id]);
    $row = $st->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
      $err = "Issued item not found.";
    } else {
      // If not returned yet, return to stock before deleting
      if (empty($row['returned_at'])) {
        inc_stock($pdo, (int)$row['item_id'], (int)$row['qty']);
      }
      $pdo->prepare("DELETE FROM issues WHERE id = ?")->execute([$issueId]);
      $msg = "Issued record deleted" . (empty($row['returned_at']) ? " (stock returned)." : ".");
    }
  } catch (Exception $e) {
    $err = "Delete failed: " . $e->getMessage();
  }
}

// ---------- uniform audit (uses requests table) ----------
if (is_get() && get('approve_audit')) {
  $rid = (int)get('approve_audit');
  try {
    $rq = $pdo->prepare("SELECT * FROM requests WHERE id = ? AND cadet_id = ? LIMIT 1");
    $rq->execute([$rid, $id]);
    $req = $rq->fetch(PDO::FETCH_ASSOC);

    if (!$req) {
      $err = "Audit request not found.";
    } elseif (($req['status'] ?? '') !== 'pending') {
      $err = "This audit is not pending.";
    } else {
      $itemName = trim((string)($req['item_name'] ?? ''));
      $sizeLabel = trim((string)($req['size'] ?? ''));
      $qty = max(1, (int)($req['qty'] ?? 1));

      $item = find_item_by_name_size($pdo, $itemName, $sizeLabel !== '' ? $sizeLabel : null);
      if (!$item) {
        $err = "Cannot approve: item not found in Items (name/size mismatch).";
      } else {
        $itemId = (int)$item['id'];

        // decrement stock + insert issue
        dec_stock($pdo, $itemId, $qty);

        $pdo->prepare("INSERT INTO issues (cadet_id, item_id, size_label, qty, issued_at) VALUES (?, ?, ?, ?, NOW())")
            ->execute([$id, $itemId, ($sizeLabel !== '' ? $sizeLabel : null), $qty]);

        // mark request approved
        $pdo->prepare("UPDATE requests SET status='approved', updated_at=NOW() WHERE id=?")->execute([$rid]);

        $msg = "Audit approved and issued (stock updated).";
      }
    }
  } catch (Exception $e) {
    $err = "Error approving audit: " . $e->getMessage();
  }
}

if (is_get() && get('reject_audit')) {
  $rid = (int)get('reject_audit');
  try {
    $pdo->prepare("UPDATE requests SET status='rejected', updated_at=NOW() WHERE id=? AND cadet_id=?")
        ->execute([$rid, $id]);
    $msg = "Audit rejected.";
  } catch (Exception $e) {
    $err = "Error rejecting audit: " . $e->getMessage();
  }
}

if (is_get() && get('delete_audit')) {
  $rid = (int)get('delete_audit');
  try {
    $pdo->prepare("DELETE FROM requests WHERE id=? AND cadet_id=?")->execute([$rid, $id]);
    $msg = "Audit deleted.";
  } catch (Exception $e) {
    $err = "Error deleting audit: " . $e->getMessage();
  }
}

if (is_post() && isset($_POST['audit_submit'])) {
  $itemName = sanitize($_POST['audit_item_name'] ?? '');
  $sizeLabel = sanitize($_POST['audit_size'] ?? '');
  $qty = max(1, (int)($_POST['audit_qty'] ?? 1));
  $notes = sanitize($_POST['audit_notes'] ?? '');

  if ($itemName === '') {
    $err = "Audit item name is required.";
  } else {
    try {
      $st = $pdo->prepare("INSERT INTO requests (cadet_id, item_name, size, qty, status, created_at, notes) VALUES (?, ?, ?, ?, 'pending', NOW(), ?)");
      $st->execute([$id, $itemName, ($sizeLabel !== '' ? $sizeLabel : null), $qty, ($notes !== '' ? $notes : null)]);
      $msg = "Audit submitted for approval.";
    } catch (Exception $e) {
      $err = "Error submitting audit: " . $e->getMessage();
    }
  }
}

// ---------- action: issue from recommendations ----------
if (is_post() && isset($_POST['issue_reco'])) {
  $itemId = (int)($_POST['reco_item_id'] ?? 0);
  $sizeLabel = sanitize($_POST['reco_size_label'] ?? '');
  $qty = max(1, (int)($_POST['reco_qty'] ?? 1));

  if ($itemId <= 0) {
    $err = "Cannot issue: item_id missing from recommendation (check items + size_map link).";
  } else {
    try {
      dec_stock($pdo, $itemId, $qty);
      $pdo->prepare("INSERT INTO issues (cadet_id, item_id, size_label, qty, issued_at) VALUES (?, ?, ?, ?, NOW())")
          ->execute([$id, $itemId, ($sizeLabel !== '' ? $sizeLabel : null), $qty]);
      $msg = "Issued from recommendation (stock updated).";
    } catch (Exception $e) {
      $err = "Issue failed: " . $e->getMessage();
    }
  }
}

// ---------- load pending audits ----------
$auditStmt = $pdo->prepare("
  SELECT id, item_name, size, qty, notes, created_at
  FROM requests
  WHERE cadet_id = ? AND status = 'pending'
  ORDER BY created_at DESC
");
$auditStmt->execute([$id]);
$pendingAudits = $auditStmt->fetchAll(PDO::FETCH_ASSOC);
$pendingCount = count($pendingAudits);

// ---------- build recommendations from size_map ----------
$measurements = [
  'cbw'       => to_num($cbw),
  'chest'     => to_num($chest),
  'waist'     => to_num($waist),
  'inseam'    => to_num($inseam),
  'head'      => to_num($head),
  'shoe_size' => to_num($shoe_size),
];

$maps = [];
$mapStmt = $pdo->prepare("
  SELECT sm.measurement, sm.uniform_item, sm.size_label, sm.item_id
  FROM size_map sm
  WHERE sm.measurement = ?
    AND ? >= sm.range_min
    AND ? <= sm.range_max
  ORDER BY sm.uniform_item ASC
");

foreach ($measurements as $mKey => $val) {
  if ($val === null) continue;
  // your ranges appear integer-based in phpMyAdmin, so we round
  $v = (int)round($val);
  $mapStmt->execute([$mKey, $v, $v]);
  $rows = $mapStmt->fetchAll(PDO::FETCH_ASSOC);
  foreach ($rows as $r) $maps[] = $r;
}

// dedupe by uniform_item (so you only get 1 row per uniform item)
$seen = [];
$recommendations = [];

foreach ($maps as $m) {
  $uniformItem = trim((string)($m['uniform_item'] ?? ''));
  if ($uniformItem === '') continue;

  $key = strtolower($uniformItem);
  if (isset($seen[$key])) continue;
  $seen[$key] = true;

  $sizeLabel = trim((string)($m['size_label'] ?? ''));
  $itemId = (int)($m['item_id'] ?? 0);

  // resolve stock qty + itemId if needed
  $stockQty = 0;

  if ($itemId > 0) {
    $it = $pdo->prepare("SELECT stock_qty FROM items WHERE id = ? LIMIT 1");
    $it->execute([$itemId]);
    $row = $it->fetch(PDO::FETCH_ASSOC);
    $stockQty = $row ? (int)$row['stock_qty'] : 0;
  } else {
    $item = find_item_by_name_size($pdo, $uniformItem, ($sizeLabel !== '' ? $sizeLabel : null));
    if ($item) {
      $itemId = (int)$item['id'];
      $stockQty = (int)$item['stock_qty'];
      // if no size_label in map but item has a size, show it
      if ($sizeLabel === '' && !empty($item['size'])) $sizeLabel = (string)$item['size'];
    }
  }

  $recommendations[] = [
    'item_id'    => $itemId,
    'item_name'  => $uniformItem,
    'size_label' => $sizeLabel,
    'stock_qty'  => $stockQty
  ];
}

// ---------- load issued uniforms ----------
$issuedStmt = $pdo->prepare("
  SELECT i.id, i.qty, i.issued_at, i.returned_at,
         it.name AS item_name, it.size AS item_size,
         i.size_label
  FROM issues i
  JOIN items it ON it.id = i.item_id
  WHERE i.cadet_id = ?
  ORDER BY i.issued_at DESC
");
$issuedStmt->execute([$id]);
$issued = $issuedStmt->fetchAll(PDO::FETCH_ASSOC);

// ---------- theme / UI ----------
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($SITE_NAME) ?> — Cadet Profile</title>

  <!-- Your site css (keep same theme) -->
  <link rel="stylesheet" href="<?= h(BASE_URL) ?>/assets/style.css">

  <!-- Bootstrap for tables/buttons if your theme already uses it -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    body { background:#f5f8fc; }
    .page-wrap { max-width: 1100px; margin: 28px auto; padding: 0 16px; }
    .card-soft { border: 1px solid #e3eaf6; border-radius: 16px; box-shadow: 0 10px 26px rgba(18,38,63,.06); }
    .section-title { font-weight: 800; color:#111827; }
    .muted { color:#607089; }
    .pill { font-size:.85rem; padding:.35rem .6rem; border-radius:999px; background:#eef3fb; }
    .logo-img { width:28px; height:28px; border-radius:8px; object-fit:cover; }
    .profile-img { width:56px; height:56px; border-radius:14px; object-fit:cover; border:1px solid #dbe6f7; }
    .btn-air { background:#0d6efd; border:none; }
    .btn-air:hover { filter:brightness(.95); }
    .btn-ghost { background:#fff; border:1px solid #c7d2e5; color:#002a5c; }
    .btn-danger-ghost { background:#fff; border:1px solid #f1b7b7; color:#b42318; }
    .table thead th { color:#6b7a90; font-weight:700; }
  </style>
</head>
<body>

<div class="page-wrap">

  <div class="d-flex align-items-center justify-content-between mb-3">
    <div class="d-flex align-items-center gap-2">
      <img src="<?= h($SITE_LOGO) ?>" class="logo-img" alt="">
      <div class="h4 mb-0">Cadet Profile</div>
    </div>
    <a class="btn btn-ghost" href="<?= h(BASE_URL) ?>/cadets/list.php">Back</a>
  </div>

  <?php if ($msg): ?>
    <div class="alert alert-success"><?= h($msg) ?></div>
  <?php endif; ?>
  <?php if ($err): ?>
    <div class="alert alert-danger"><?= h($err) ?></div>
  <?php endif; ?>

  <!-- Profile card -->
  <div class="card card-soft p-4 mb-4">
    <div class="d-flex align-items-center gap-3">
      <?php
        $img = $profile_image ? (BASE_URL . '/' . ltrim((string)$profile_image, '/')) : (BASE_URL . '/assets/profile.png');
      ?>
      <img src="<?= h($img) ?>" class="profile-img" alt="Profile">
      <div class="flex-grow-1">
        <div class="row g-2">
          <div class="col-md-6">
            <div><b>Name:</b> <?= h($name) ?></div>
            <div><b>Rank:</b> <?= h($rank) ?></div>
            <div><b>Cadet ID:</b> <?= (int)$cadet['id'] ?></div>
          </div>
          <div class="col-md-6">
            <div class="row g-2">
              <div class="col-6"><b>Head:</b> <?= h($head) ?></div>
              <div class="col-6"><b>CBW:</b> <?= h($cbw) ?></div>
              <div class="col-6"><b>Chest:</b> <?= h($chest) ?></div>
              <div class="col-6"><b>Waist:</b> <?= h($waist) ?></div>
              <div class="col-6"><b>Inseam:</b> <?= h($inseam) ?></div>
              <div class="col-6"><b>Shoe Size:</b> <?= h($shoe_size) ?></div>
            </div>
          </div>
        </div>
      </div>

      <div class="d-flex gap-2">
        <a class="btn btn-air text-white" href="<?= h(BASE_URL) ?>/cadets/edit.php?id=<?= (int)$cadet['id'] ?>">Edit</a>
        <a class="btn btn-air text-white" href="<?= h(BASE_URL) ?>/reports/cadet_issue.php?id=<?= (int)$cadet['id'] ?>">Print Issue Report</a>
      </div>
    </div>
  </div>

  <!-- Uniform audit -->
  <div class="card card-soft p-4 mb-4">
    <div class="d-flex align-items-center justify-content-between">
      <div>
        <div class="section-title h5 mb-1">Uniform Audit (Pending Approval)</div>
        <div class="muted">Staff can record items a cadet already has. Approve to add to issued and decrement stock.</div>
      </div>
      <span class="pill"><?= (int)$pendingCount ?> pending</span>
    </div>

    <hr>

    <?php if (!$pendingAudits): ?>
      <div class="muted mb-3">No pending audit items for this cadet.</div>
    <?php else: ?>
      <div class="table-responsive mb-3">
        <table class="table table-sm align-middle">
          <thead>
            <tr>
              <th>Date</th><th>Item</th><th>Size</th><th>Qty</th><th>Notes</th><th style="width:210px;">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pendingAudits as $r): ?>
              <tr>
                <td><?= h($r['created_at'] ?? '') ?></td>
                <td><?= h($r['item_name'] ?? '') ?></td>
                <td><?= h($r['size'] ?? '') ?></td>
                <td><?= (int)($r['qty'] ?? 1) ?></td>
                <td class="muted"><?= h($r['notes'] ?? '') ?></td>
                <td>
                  <a class="btn btn-sm btn-air text-white"
                     href="?id=<?= $id ?>&approve_audit=<?= (int)$r['id'] ?>"
                     onclick="return confirm('Approve and issue this audit item? Stock will be decremented.');">
                    Approve
                  </a>
                  <a class="btn btn-sm btn-ghost"
                     href="?id=<?= $id ?>&reject_audit=<?= (int)$r['id'] ?>"
                     onclick="return confirm('Reject this audit item?');">
                    Reject
                  </a>
                  <a class="btn btn-sm btn-danger-ghost"
                     href="?id=<?= $id ?>&delete_audit=<?= (int)$r['id'] ?>"
                     onclick="return confirm('Delete this audit record?');">
                    Delete
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

    <hr>

    <div class="section-title mb-2">Submit an Audit Item</div>
    <form method="post" class="row g-2">
      <input type="hidden" name="audit_submit" value="1">
      <div class="col-md-6">
        <label class="form-label">Item (must match Items name)</label>
        <input class="form-control" name="audit_item_name" placeholder="e.g., SD Shirt, Men's, Slim Fit, L/S AAFC" required>
      </div>
      <div class="col-md-3">
        <label class="form-label">Size</label>
        <input class="form-control" name="audit_size" placeholder="e.g., 37R">
      </div>
      <div class="col-md-3">
        <label class="form-label">Qty</label>
        <input class="form-control" name="audit_qty" type="number" min="1" value="1">
      </div>
      <div class="col-12">
        <label class="form-label">Notes</label>
        <input class="form-control" name="audit_notes" placeholder="Optional notes (e.g., already has item but not recorded)">
      </div>
      <div class="col-12 mt-2">
        <button class="btn btn-air text-white">Submit for Approval</button>
      </div>
    </form>
  </div>

  <!-- Recommendations -->
  <div class="card card-soft p-4 mb-4">
    <div class="section-title h5 mb-1">Recommended Uniform Sizes</div>
    <div class="muted">Based on current measurements and your size_map.</div>
    <hr>

    <?php if (!$recommendations): ?>
      <div class="alert alert-warning mb-0">
        No recommendations found. Check your <b>size_map</b> entries (measurement + ranges) for this cadet’s values.
        <div class="muted mt-2">
          Tip: Your size_map measurement values must match exactly:
          <code>cbw</code>, <code>chest</code>, <code>waist</code>, <code>inseam</code>, <code>head</code>, <code>shoe_size</code>.
        </div>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-sm align-middle">
          <thead>
            <tr>
              <th>Item</th>
              <th>Size</th>
              <th>In Stock</th>
              <th style="width:220px;">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recommendations as $r): ?>
              <tr>
                <td><?= h($r['item_name']) ?></td>
                <td><?= h($r['size_label']) ?></td>
                <td><?= (int)$r['stock_qty'] ?></td>
                <td>
                  <form method="post" class="d-flex gap-2 align-items-center">
                    <input type="hidden" name="issue_reco" value="1">
                    <input type="hidden" name="reco_item_id" value="<?= (int)$r['item_id'] ?>">
                    <input type="hidden" name="reco_size_label" value="<?= h($r['size_label']) ?>">
                    <input class="form-control form-control-sm" style="width:80px;" type="number" name="reco_qty" min="1" value="1">
                    <button class="btn btn-sm btn-air text-white"
                            <?= ((int)$r['item_id'] <= 0) ? 'disabled title="Item not linked (item_id missing). Fix size_map.item_id or match Items name+size."' : '' ?>>
                      Issue Uniform
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <!-- Issued uniforms -->
  <div class="card card-soft p-4 mb-5">
    <div class="section-title h5 mb-1">Issued Uniforms</div>
    <div class="muted">Items currently issued to this cadet. Returning/deleting updates stock.</div>
    <hr>

    <?php if (!$issued): ?>
      <div class="muted">No uniform items issued yet.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-sm align-middle">
          <thead>
            <tr>
              <th>Date</th>
              <th>Item</th>
              <th>Size</th>
              <th>Qty</th>
              <th>Status</th>
              <th style="width:220px;">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($issued as $r): ?>
              <?php
                $status = !empty($r['returned_at']) ? 'Returned' : 'Issued';
                $sizeShown = $r['size_label'] ?? '';
                if ($sizeShown === '' || $sizeShown === null) $sizeShown = $r['item_size'] ?? '';
              ?>
              <tr>
                <td><?= h($r['issued_at']) ?></td>
                <td><?= h($r['item_name']) ?></td>
                <td><?= h($sizeShown) ?></td>
                <td><?= (int)$r['qty'] ?></td>
                <td><span class="pill"><?= h($status) ?></span></td>
                <td>
                  <?php if (empty($r['returned_at'])): ?>
                    <a class="btn btn-sm btn-ghost"
                       href="?id=<?= $id ?>&return_issue=<?= (int)$r['id'] ?>"
                       onclick="return confirm('Mark as returned and add back to stock?');">
                      Return
                    </a>
                  <?php else: ?>
                    <span class="muted">—</span>
                  <?php endif; ?>

                  <a class="btn btn-sm btn-danger-ghost"
                     href="?id=<?= $id ?>&delete_issue=<?= (int)$r['id'] ?>"
                     onclick="return confirm('Delete this issued record? If not returned, stock will be returned.');">
                    Delete
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="text-center muted mb-4">© <?= date('Y') ?> — <?= h($SITE_NAME) ?></div>
</div>

</body>
</html>
