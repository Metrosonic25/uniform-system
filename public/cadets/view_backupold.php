<?php
// AAFC Cadet Profile (v6) - Professional rebuilt view.php
// Includes: profile + issued + return + audit pending approval + smart recommendations (height/inseam/cbw S/R/L + neck mapping)

$APP_ROOT = realpath(__DIR__ . '/../../');
if (!$APP_ROOT) { die("APP_ROOT not found."); }

// Core includes (absolute paths so you never get ../includes/db.php errors)
require_once $APP_ROOT . '/config.php';
require_once $APP_ROOT . '/includes/db.php';
require_once $APP_ROOT . '/includes/functions.php';
require_once $APP_ROOT . '/includes/site_settings.php';

// If your system has login, keep it. If not, comment this out.
if (function_exists('require_login')) {
  require_login();
}

// ----------------------------- local helpers (avoid name collisions) -----------------------------
function aafc_h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function aafc_is_post(): bool { return (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'); }
function aafc_is_get(): bool { return (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET'); }
function aafc_get(string $k, $default=null) { return $_GET[$k] ?? $default; }
function aafc_post(string $k, $default=null) { return $_POST[$k] ?? $default; }

function aafc_num_or_null($v) {
  if ($v === null) return null;
  $v = trim((string)$v);
  if ($v === '') return null;
  if (!is_numeric($v)) return null;
  return (float)$v; // allow decimals like 8.5
}

function aafc_table_exists(PDO $pdo, string $table): bool {
  try {
    $st = $pdo->prepare("SHOW TABLES LIKE ?");
    $st->execute([$table]);
    return (bool)$st->fetchColumn();
  } catch (Exception $e) {
    return false;
  }
}

function aafc_col_exists(PDO $pdo, string $table, string $col): bool {
  try {
    $st = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
    $st->execute([$col]);
    return (bool)$st->fetch(PDO::FETCH_ASSOC);
  } catch (Exception $e) {
    return false;
  }
}

// ----------------------------- smart uniform-store length logic -----------------------------
// All lengths are CM (you confirmed cm)

function aafc_height_code($height_cm): string {
  if ($height_cm === null) return '';
  $h = (float)$height_cm;
  // Height-based (Coats/Jackets)
  if ($h < 170) return 'S';
  if ($h <= 183) return 'R';
  return 'L';
}

function aafc_inseam_code($inseam_cm): string {
  if ($inseam_cm === null) return '';
  $i = (float)$inseam_cm;
  // Inseam-based (Trousers/Pants)
  if ($i < 72) return 'S';
  if ($i <= 82) return 'R';
  return 'L';
}

function aafc_cbw_code($cbw_cm, $height_cm=null): string {
  // CBW drives shirt length S/R/L (fallback to height if CBW missing)
  if ($cbw_cm === null || $cbw_cm === '') {
    return $height_cm !== null ? aafc_height_code($height_cm) : '';
  }

  $c = (float)$cbw_cm;

  // Practical “uniform-store” style bands (tweak anytime)
  // Typical CBW for youth/adult: ~70–95cm
  if ($c < 78) return 'S';
  if ($c <= 88) return 'R';
  return 'L';
}

function aafc_cm_to_inches($cm): ?float {
  if ($cm === null || $cm === '' || !is_numeric($cm)) return null;
  return round(((float)$cm) / 2.54, 1);
}

function aafc_is_gpu_field_trouser(string $itemName): bool {
  $n = strtolower($itemName);
  return strpos($n, 'trousers') !== false
      && strpos($n, 'camouflage') !== false
      && strpos($n, 'gpuaf') !== false;
}

function aafc_gpu_length_code($inseam_cm): string {
  if ($inseam_cm === null || $inseam_cm === '' || !is_numeric($inseam_cm)) return 'R';

  $i = (float)$inseam_cm;
  if ($i < 68) return 'XS';
  if ($i < 74) return 'S';
  if ($i <= 82) return 'R';
  if ($i <= 88) return 'L';
  return 'XL';
}

function aafc_item_needs_height_len(string $itemName): bool {
  $n = strtolower($itemName);
  return (strpos($n, 'coat') !== false) || (strpos($n, 'jacket') !== false);
}

function aafc_item_needs_inseam_len(string $itemName): bool {
  $n = strtolower($itemName);
  return (strpos($n, 'trouser') !== false) || (strpos($n, 'trousers') !== false) ||
         (strpos($n, 'pant') !== false) || (strpos($n, 'pants') !== false);
}

function aafc_item_needs_cbw_len(string $itemName): bool {
  $n = strtolower($itemName);
  // SD shirts + most shirts use S/R/L suffix
  return (strpos($n, 'shirt') !== false);
}

// Build final size label (e.g. 35 + R => 35R, 90 + S => 90S, "8 Wide" stays as-is)
function aafc_build_size_label(string $itemName, string $baseSize, $inseam_cm, $height_cm, $cbw_cm, $waist_cm = null): string {
  $baseSize = trim($baseSize);
  if ($baseSize === '') return '';

  // GPU field trousers: inch waist + XS/S/R/L/XL, e.g. 28R
  if (aafc_is_gpu_field_trouser($itemName)) {
    $waistIn = aafc_cm_to_inches($waist_cm);
    $lenCode = aafc_gpu_length_code($inseam_cm);
    if ($waistIn !== null) {
      return ((int) round($waistIn)) . $lenCode;
    }
    return $baseSize;
  }

  // If already ends with S/R/L, keep it
  $last = strtoupper(substr($baseSize, -1));
  if (in_array($last, ['S','R','L'], true)) {
    return $baseSize;
  }

  // DON’T append length codes to non-length shoe sizes like "8 Wide" / "7.5"
  // (boots/shoes should come straight from size_map)
  $lower = strtolower($itemName);
  if (strpos($lower, 'boot') !== false || strpos($lower, 'shoe') !== false) {
    return $baseSize;
  }

  // Shirts: use CBW length
  if (aafc_item_needs_cbw_len($itemName)) {
    $code = aafc_cbw_code($cbw_cm, $height_cm);
    return $code ? ($baseSize . $code) : $baseSize;
  }

  // Coats/jackets: use height length
  if (aafc_item_needs_height_len($itemName)) {
    $code = aafc_height_code($height_cm);
    return $code ? ($baseSize . $code) : $baseSize;
  }

  // Trousers/pants: use inseam length
  if (aafc_item_needs_inseam_len($itemName)) {
    $code = aafc_inseam_code($inseam_cm);
    return $code ? ($baseSize . $code) : $baseSize;
  }

  return $baseSize;
}

// “Uniform store” lookup: try exact, then alternate lengths (R->S/L etc)
function aafc_find_stock(PDO $pdo, string $itemName, string $sizeLabel): ?array {
  $itemName = trim($itemName);
  $sizeLabel = trim($sizeLabel);

  if ($itemName === '') return null;

  // Exact match first
  if ($sizeLabel !== '') {
    $q = $pdo->prepare("SELECT id, name, size, stock_qty FROM items WHERE name = ? AND size = ? LIMIT 1");
    $q->execute([$itemName, $sizeLabel]);
    $row = $q->fetch(PDO::FETCH_ASSOC);
    if ($row) return $row;
  }

  // If no size given, try name only
  if ($sizeLabel === '') {
    $q = $pdo->prepare("SELECT id, name, size, stock_qty FROM items WHERE name = ? LIMIT 1");
    $q->execute([$itemName]);
    $row = $q->fetch(PDO::FETCH_ASSOC);
    if ($row) return $row;
  }

  // Alternate sizes for S/R/L based items
  $alts = [];
  $last = strtoupper(substr($sizeLabel, -1));
  if (in_array($last, ['S','R','L'], true)) {
    $stem = substr($sizeLabel, 0, -1);
    if ($last === 'R') { $alts = [$stem.'S', $stem.'L']; }
    if ($last === 'S') { $alts = [$stem.'R', $stem.'L']; }
    if ($last === 'L') { $alts = [$stem.'R', $stem.'S']; }
  }

  foreach ($alts as $alt) {
    $q = $pdo->prepare("SELECT id, name, size, stock_qty FROM items WHERE name = ? AND size = ? LIMIT 1");
    $q->execute([$itemName, $alt]);
    $row = $q->fetch(PDO::FETCH_ASSOC);
    if ($row) return $row;
  }

  return null;
}

// Pull size_map rows for a measurement at a specific value
function aafc_map_for(PDO $pdo, string $measurement, $value): array {
  if ($value === null) return [];
  $val = (float)$value;

  if (!aafc_table_exists($pdo, 'size_map')) return [];

  $st = $pdo->prepare("
    SELECT uniform_item, size_label, item_id
    FROM size_map
    WHERE measurement = ?
      AND ? >= range_min
      AND ? <= range_max
    ORDER BY uniform_item ASC, range_min ASC
  ");
  $st->execute([$measurement, $val, $val]);
  return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

// ----------------------------- load cadet -----------------------------
$id = (int) aafc_get('id', 0);
if ($id <= 0) { http_response_code(400); die("Missing cadet id."); }

$cadetStmt = $pdo->prepare("SELECT * FROM cadets WHERE id = ? LIMIT 1");
$cadetStmt->execute([$id]);
$cadet = $cadetStmt->fetch(PDO::FETCH_ASSOC);
if (!$cadet) { http_response_code(404); die("Cadet not found."); }

// Core identity
$cadetName = trim((string)($cadet['name'] ?? ''));
if ($cadetName === '') {
  $cadetName = trim((string)($cadet['first_name'] ?? '') . ' ' . (string)($cadet['last_name'] ?? ''));
}
$rank = (string)($cadet['rank'] ?? '');
$cadetIdText = (string)($cadet['cadet_id'] ?? '');

// Gender / sex
$gender = strtolower(trim((string)($cadet['gender'] ?? $cadet['sex'] ?? '')));
$isFemale = in_array($gender, ['female','f','woman','women'], true);
$isMale   = in_array($gender, ['male','m','man','men'], true);

// Measurements
$head      = aafc_num_or_null($cadet['head'] ?? null);
$cbw       = aafc_num_or_null($cadet['cbw'] ?? null);
$chest     = aafc_num_or_null($cadet['chest'] ?? null);
$waist     = aafc_num_or_null($cadet['waist'] ?? null);
$inseam    = aafc_num_or_null($cadet['inseam'] ?? null);
$shoe_size = aafc_num_or_null($cadet['shoe_size'] ?? $cadet['shoe'] ?? null);

// New fields
$neck      = aafc_num_or_null($cadet['neck'] ?? null);
$height_cm = aafc_num_or_null($cadet['height'] ?? $cadet['height_cm'] ?? null);

$msg = '';
$err = '';

// ----------------------------- Audit: approvals from requests table -----------------------------
$pendingAudits = [];
$pendingCount  = 0;

if (aafc_table_exists($pdo, 'requests')) {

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

        $stock = aafc_find_stock($pdo, $itemName, $sizeLabel);
        if (!$stock) {
          $err = "Cannot approve: item not found in Items (name/size mismatch).";
        } else {
          $itemId = (int)$stock['id'];

          $pdo->prepare("UPDATE items SET stock_qty = GREATEST(stock_qty - ?, 0) WHERE id = ?")
              ->execute([$qty, $itemId]);

          if (aafc_table_exists($pdo, 'issues')) {
            $pdo->prepare("INSERT INTO issues (cadet_id, item_id, size_label, qty, issued_at) VALUES (?, ?, ?, ?, NOW())")
                ->execute([$id, $itemId, ($sizeLabel !== '' ? $sizeLabel : ($stock['size'] ?? null)), $qty]);
          }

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
    $itemName  = trim((string)aafc_post('audit_item_name', ''));
    $sizeLabel = trim((string)aafc_post('audit_size', ''));
    $qty       = max(1, (int)aafc_post('audit_qty', 1));
    $notes     = trim((string)aafc_post('audit_notes', ''));

    if ($itemName === '') {
      $err = "Audit item name is required.";
    } else {
      try {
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

  try {
    $auditStmt = $pdo->prepare("
      SELECT id, item_name, size, qty, notes, created_at
      FROM requests
      WHERE cadet_id = ?
        AND status = 'pending'
        AND (requester_email IS NULL OR requester_email = '')
      ORDER BY created_at DESC
    ");
    $auditStmt->execute([$id]);
    $pendingAudits = $auditStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $pendingCount  = count($pendingAudits);
  } catch (Exception $e) {
    $pendingAudits = [];
    $pendingCount  = 0;
  }
}

// ----------------------------- Recommendations (size_map + smart S/R/L) -----------------------------
$waist_maps = aafc_map_for($pdo, 'waist', $waist);
$gpu_waist_maps = [];

$waist_in = aafc_cm_to_inches($waist);

if ($waist_in !== null && aafc_table_exists($pdo, 'size_map')) {
  $st = $pdo->prepare("
    SELECT uniform_item, size_label, item_id
    FROM size_map
    WHERE measurement = 'waist'
      AND ? >= range_min
      AND ? <= range_max
      AND LOWER(uniform_item) LIKE '%trousers%'
      AND LOWER(uniform_item) LIKE '%camouflage%'
      AND LOWER(uniform_item) LIKE '%gpuaf%'
    ORDER BY uniform_item ASC, range_min ASC
  ");
  $st->execute([$waist_in, $waist_in]);
  $gpu_waist_maps = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

$maps = array_merge(
  aafc_map_for($pdo, 'neck', $neck),        // ✅ ADD NECK
  aafc_map_for($pdo, 'cbw', $cbw),
  aafc_map_for($pdo, 'chest', $chest),
  $waist_maps,
  $gpu_waist_maps,
  aafc_map_for($pdo, 'inseam', $inseam),
  aafc_map_for($pdo, 'head', $head),
  aafc_map_for($pdo, 'shoe_size', $shoe_size)
);

// Gender-aware preference
if (!empty($maps) && ($isFemale || $isMale)) {
  $preferred = [];
  $fallback  = [];

  foreach ($maps as $m) {
    $u = strtolower((string)($m['uniform_item'] ?? ''));
    $looksFemale = (strpos($u,'women') !== false) || (strpos($u,'woman') !== false);
    $looksMale   = (strpos($u,'men') !== false) || (strpos($u,'man') !== false);

    if ($isFemale) {
      if ($looksFemale) $preferred[] = $m; else $fallback[] = $m;
    } elseif ($isMale) {
      if ($looksMale) $preferred[] = $m; else $fallback[] = $m;
    }
  }

  if (count($preferred) > 0) {
    $maps = array_merge($preferred, $fallback);
  }
}

// Deduplicate
$seen = [];
$recommendations = [];

foreach ($maps as $m) {
  $uniformItem = trim((string)($m['uniform_item'] ?? ''));
  if ($uniformItem === '') continue;

  $baseSize = trim((string)($m['size_label'] ?? ''));
  $key = strtolower($uniformItem . '|' . $baseSize);
  if (isset($seen[$key])) continue;
  $seen[$key] = true;

  // ✅ Build final size using CBW/Height/Inseam rules
  $sizeLabel = aafc_build_size_label($uniformItem, $baseSize, $inseam, $height_cm, $cbw, $waist);

  // Resolve stock
  $itemId = (int)($m['item_id'] ?? 0);
  $stockQty = 0;

  if ($itemId > 0) {
    $it = $pdo->prepare("SELECT id, name, size, stock_qty FROM items WHERE id = ? LIMIT 1");
    $it->execute([$itemId]);
    $row = $it->fetch(PDO::FETCH_ASSOC);

    if ($row) {
      $stockQty = (int)$row['stock_qty'];

      // If smart-built size differs, try exact stock row by name+size
      if ($sizeLabel !== '' && !empty($row['size']) && (string)$row['size'] !== $sizeLabel) {
        $stock = aafc_find_stock($pdo, $uniformItem, $sizeLabel);
        if ($stock) {
          $itemId = (int)$stock['id'];
          $stockQty = (int)$stock['stock_qty'];
          $sizeLabel = (string)($stock['size'] ?? $sizeLabel);
        }
      } else {
        if ($sizeLabel === '' && !empty($row['size'])) $sizeLabel = (string)$row['size'];
      }
    }
  } else {
    $stock = aafc_find_stock($pdo, $uniformItem, $sizeLabel);
    if ($stock) {
      $itemId = (int)$stock['id'];
      $stockQty = (int)$stock['stock_qty'];
      $sizeLabel = (string)($stock['size'] ?? $sizeLabel);
    }
  }

  $recommendations[] = [
    'uniform_item' => $uniformItem,
    'size_label'   => $sizeLabel,
    'item_id'      => $itemId,
    'stock_qty'    => $stockQty,
  ];
}

// ----------------------------- Issued items (issues table) + Return button -----------------------------
$issued = [];
if (aafc_table_exists($pdo, 'issues')) {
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
    $issued = [];
  }
}


// ----------------------------- Uniform readiness summary -----------------------------
$issuedActiveNames = [];
$issuedActiveKeys  = [];

if (aafc_table_exists($pdo, 'issues')) {
  try {
    $issuedActiveStmt = $pdo->prepare("
      SELECT it.name AS item_name, COALESCE(i.size_label, it.size, '') AS size_label
      FROM issues i
      JOIN items it ON it.id = i.item_id
      WHERE i.cadet_id = ?
        AND (i.returned_at IS NULL OR i.returned_at = '')
    ");
    $issuedActiveStmt->execute([$id]);
    $issuedActiveRows = $issuedActiveStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    foreach ($issuedActiveRows as $ir) {
      $iname = trim((string)($ir['item_name'] ?? ''));
      $isize = trim((string)($ir['size_label'] ?? ''));
      if ($iname === '') continue;

      $issuedActiveNames[strtolower($iname)] = true;
      $issuedActiveKeys[strtolower($iname . '|' . $isize)] = true;
    }
  } catch (Exception $e) {
    $issuedActiveNames = [];
    $issuedActiveKeys  = [];
  }
}

$readinessRequired = [];
$readinessIssued   = [];

foreach ($recommendations as $rec) {
  $iname = trim((string)($rec['uniform_item'] ?? ''));
  $isize = trim((string)($rec['size_label'] ?? ''));
  if ($iname === '') continue;

  $nkey = strtolower($iname);
  if (!isset($readinessRequired[$nkey])) {
    $readinessRequired[$nkey] = [
      'item_name' => $iname,
      'size_label' => $isize
    ];
  }

  if (isset($issuedActiveNames[$nkey])) {
    $readinessIssued[$nkey] = true;
  }
}

$readinessTotal = count($readinessRequired);
$readinessHave  = count($readinessIssued);
$readinessMissing = max(0, $readinessTotal - $readinessHave);
$readinessPct = ($readinessTotal > 0) ? (int)round(($readinessHave / $readinessTotal) * 100) : 0;

$readinessLabel = 'Getting started';
$readinessClass = 'bg-danger';

if ($readinessPct >= 100) {
  $readinessLabel = 'Fully kitted out';
  $readinessClass = 'bg-success';
} elseif ($readinessPct >= 80) {
  $readinessLabel = 'Almost complete';
  $readinessClass = 'bg-success';
} elseif ($readinessPct >= 50) {
  $readinessLabel = 'Partially complete';
  $readinessClass = 'bg-warning';
} elseif ($readinessPct > 0) {
  $readinessLabel = 'In progress';
  $readinessClass = 'bg-warning';
}

// ----------------------------- Render -----------------------------
$page_title = "Cadet Profile";
require_once $APP_ROOT . '/public/_layout_header.php';

$img = trim((string)($cadet['profile_image'] ?? $cadet['profile_photo'] ?? $cadet['photo'] ?? ''));
$imgUrl = ($img !== '') ? (BASE_URL . '/' . ltrim($img, '/')) : '';
?>

<div class="container-xxl py-4">

  <div class="d-flex align-items-center justify-content-between mb-3">
    <div>
      <h1 class="h3 mb-0">Cadet Profile</h1>
      <div class="text-muted small">Manage profile, recommendations, issues, and audits.</div>
    </div>
    <div class="d-flex gap-2">
      <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/cadets/list.php"><i class="bi bi-arrow-left"></i> Back</a>
      <a class="btn btn-primary" href="<?= BASE_URL ?>/cadets/edit.php?id=<?= (int)$id ?>"><i class="bi bi-pencil"></i> Edit</a>
    </div>
  </div>

  <?php if ($msg): ?>
    <div class="alert alert-success"><?= aafc_h($msg) ?></div>
  <?php endif; ?>
  <?php if ($err): ?>
    <div class="alert alert-danger"><?= aafc_h($err) ?></div>
  <?php endif; ?>

  <!-- Profile card -->
  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <div class="row g-3 align-items-center">
        <div class="col-12 col-md-2 text-center">
          <?php if ($imgUrl): ?>
            <img src="<?= aafc_h($imgUrl) ?>" class="rounded-3 border" style="width:96px;height:96px;object-fit:cover;" alt="Profile photo">
          <?php else: ?>
            <div class="rounded-3 border bg-light d-inline-flex align-items-center justify-content-center" style="width:96px;height:96px;">
              <i class="bi bi-person-circle fs-1 text-secondary"></i>
            </div>
          <?php endif; ?>
        </div>

        <div class="col-12 col-md-5">
          <div class="fw-semibold fs-4"><?= aafc_h($cadetName) ?></div>
          <div class="text-muted">
            <span class="me-3"><strong>Rank:</strong> <?= aafc_h($rank) ?></span>
            <span><strong>Cadet ID:</strong> <?= aafc_h($cadetIdText) ?></span>
          </div>
          <div class="text-muted mt-1">
            <strong>Gender:</strong>
            <?php if ($isFemale): ?> Female
            <?php elseif ($isMale): ?> Male
            <?php else: ?> <?= aafc_h($cadet['gender'] ?? $cadet['sex'] ?? '—') ?>
            <?php endif; ?>
          </div>

          <div class="mt-3 d-flex gap-2 flex-wrap">
            <a class="btn btn-outline-primary" href="<?= BASE_URL ?>/reports/cadet_issue.php?cadet_id=<?= (int)$id ?>">
              <i class="bi bi-printer"></i> Print Issue Report
            </a>
          </div>
        </div>

        <div class="col-12 col-md-5">
          <div class="row g-2 small">
            <div class="col-6"><strong>Head:</strong> <?= $head !== null ? aafc_h($head) : '—' ?></div>
            <div class="col-6"><strong>CBW:</strong> <?= $cbw !== null ? aafc_h($cbw) : '—' ?></div>
            <div class="col-6"><strong>Chest:</strong> <?= $chest !== null ? aafc_h($chest) : '—' ?></div>
            <div class="col-6"><strong>Waist:</strong> <?= $waist !== null ? aafc_h($waist) : '—' ?></div>
            <div class="col-6"><strong>Inseam (cm):</strong> <?= $inseam !== null ? aafc_h($inseam) : '—' ?></div>
            <div class="col-6"><strong>Shoe Size:</strong> <?= $shoe_size !== null ? aafc_h($shoe_size) : '—' ?></div>

            <div class="col-6"><strong>Neck:</strong> <?= $neck !== null ? aafc_h($neck) : '—' ?></div>
            <div class="col-6"><strong>Height (cm):</strong> <?= $height_cm !== null ? aafc_h($height_cm) : '—' ?></div>
          </div>

          <div class="text-muted small mt-2">
            <span class="me-3"><strong>Shirt length:</strong> <?= ($cbw !== null || $height_cm !== null) ? aafc_h(aafc_cbw_code($cbw, $height_cm)) : '—' ?></span>
            <span class="me-3"><strong>Coat length:</strong> <?= $height_cm !== null ? aafc_h(aafc_height_code($height_cm)) : '—' ?></span>
            <span><strong>Trouser length:</strong> <?= $inseam !== null ? aafc_h(aafc_inseam_code($inseam)) : '—' ?></span>
          </div>
        </div>
      </div>
    </div>
  </div>


  <!-- Uniform readiness -->
  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <div>
          <h2 class="h5 mb-1">Uniform Readiness</h2>
          <div class="text-muted small">
            Based on the current recommendation list compared with active issued items.
          </div>
        </div>
        <div class="text-md-end">
          <div class="fw-semibold fs-5"><?= (int)$readinessPct ?>%</div>
          <div class="text-muted small"><?= aafc_h($readinessLabel) ?></div>
        </div>
      </div>

      <div class="progress mt-3" role="progressbar" aria-label="Uniform readiness" aria-valuenow="<?= (int)$readinessPct ?>" aria-valuemin="0" aria-valuemax="100" style="height: 18px;">
        <div class="progress-bar <?= aafc_h($readinessClass) ?>" style="width: <?= (int)$readinessPct ?>%;">
          <?= (int)$readinessPct ?>%
        </div>
      </div>

      <div class="row g-3 mt-2">
        <div class="col-12 col-md-4">
          <div class="border rounded-3 p-3 h-100">
            <div class="text-muted small">Required items</div>
            <div class="fs-4 fw-semibold"><?= (int)$readinessTotal ?></div>
          </div>
        </div>
        <div class="col-12 col-md-4">
          <div class="border rounded-3 p-3 h-100">
            <div class="text-muted small">Already issued</div>
            <div class="fs-4 fw-semibold"><?= (int)$readinessHave ?></div>
          </div>
        </div>
        <div class="col-12 col-md-4">
          <div class="border rounded-3 p-3 h-100">
            <div class="text-muted small">Still missing</div>
            <div class="fs-4 fw-semibold"><?= (int)$readinessMissing ?></div>
          </div>
        </div>
      </div>

      <?php if ($readinessTotal > 0): ?>
        <div class="text-muted small mt-3">
          This counts unique recommended uniform items and marks them complete when an active issued record exists for the same item.
        </div>
      <?php else: ?>
        <div class="alert alert-warning mt-3 mb-0">
          No recommended items are available yet, so readiness cannot be calculated.
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Audit pending -->
  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <div class="d-flex align-items-start justify-content-between">
        <div>
          <h2 class="h5 mb-1">Uniform Audit <span class="text-muted">(Pending Approval)</span></h2>
          <div class="text-muted small">Record what the cadet already has. Approve to add to issued + decrement stock.</div>
        </div>
        <span class="badge rounded-pill text-bg-primary"><?= (int)$pendingCount ?> pending</span>
      </div>

      <?php if ((int)$pendingCount === 0): ?>
        <div class="text-muted mt-3">No pending audit items for this cadet.</div>
      <?php else: ?>
        <div class="table-responsive mt-3">
          <table class="table align-middle">
            <thead>
              <tr class="text-muted">
                <th style="width:170px;">Date</th>
                <th>Item</th>
                <th style="width:120px;">Size</th>
                <th style="width:80px;">Qty</th>
                <th>Notes</th>
                <th style="width:240px;">Actions</th>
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
                      <a class="btn btn-sm btn-primary"
                         href="?id=<?= (int)$id ?>&approve_audit=<?= (int)$a['id'] ?>"
                         onclick="return confirm('Approve this audit and issue the item (stock will decrement)?');">
                         Approve
                      </a>
                      <a class="btn btn-sm btn-outline-secondary"
                         href="?id=<?= (int)$id ?>&reject_audit=<?= (int)$a['id'] ?>"
                         onclick="return confirm('Reject this audit?');">
                         Reject
                      </a>
                      <a class="btn btn-sm btn-outline-danger"
                         href="?id=<?= (int)$id ?>&delete_audit=<?= (int)$a['id'] ?>"
                         onclick="return confirm('Delete this audit record?');">
                         Delete
                      </a>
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
          <input class="form-control" name="audit_item_name" placeholder="e.g., Hat Service Fur Felt Khaki" required>
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label">Size</label>
          <input class="form-control" name="audit_size" placeholder="e.g., 56 / 90R / 8 Wide">
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label">Qty</label>
          <input class="form-control" type="number" name="audit_qty" min="1" value="1">
        </div>
        <div class="col-12">
          <label class="form-label">Notes</label>
          <input class="form-control" name="audit_notes" placeholder="Optional notes">
        </div>
        <div class="col-12">
          <button class="btn btn-primary" type="submit"><i class="bi bi-send"></i> Submit for Approval</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Recommendations -->
  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <h2 class="h5 mb-1">Recommended Uniform Sizes</h2>
      <div class="text-muted small mb-3">
        Based on measurements + size_map.
        Shirts use <strong>CBW</strong> (S/R/L).
        Coats use <strong>Height</strong> (S/R/L).
        Trousers use <strong>Inseam</strong> (S/R/L).
      </div>

      <?php if (count($recommendations) === 0): ?>
        <div class="alert alert-warning mb-0">
          No recommendations found. Check <code>size_map</code> ranges for this cadet’s values.
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table align-middle">
            <thead>
              <tr class="text-muted">
                <th>Item</th>
                <th style="width:140px;">Size</th>
                <th style="width:120px;">In Stock</th>
                <th style="width:260px;">Action</th>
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
                        <button class="btn btn-sm btn-primary" <?= ((int)$r['stock_qty'] <= 0) ? 'disabled' : '' ?> type="submit">
                          <i class="bi bi-box-arrow-in-down"></i> Issue
                        </button>
                      </form>
                      <div class="text-muted small mt-1">Issues from stock (disabled if none in stock).</div>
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

  <!-- Issued + Return -->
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
                <th style="width:140px;">Size</th>
                <th style="width:80px;">Qty</th>
                <th style="width:140px;">Status</th>
                <th style="width:170px;">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($issued as $row): ?>
                <?php $returned = !empty($row['returned_at']); ?>
                <tr>
                  <td><?= aafc_h($row['issued_at'] ?? '') ?></td>
                  <td><?= aafc_h($row['item_name'] ?? '') ?></td>
                  <td><?= aafc_h($row['size_label'] ?? '') ?></td>
                  <td><?= (int)($row['qty'] ?? 1) ?></td>
                  <td>
                    <?php if ($returned): ?>
                      <span class="badge rounded-pill text-bg-secondary">Returned</span>
                    <?php else: ?>
                      <span class="badge rounded-pill text-bg-primary">Issued</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if (!$returned): ?>
                      <form method="post"
                            action="<?= BASE_URL ?>/issues/return.php"
                            onsubmit="return confirm('Return this item to stock?');"
                            style="display:inline;">
                        <input type="hidden" name="issue_id" value="<?= (int)$row['id'] ?>">
                        <input type="hidden" name="cadet_id" value="<?= (int)$id ?>">
                        <button class="btn btn-sm btn-warning" type="submit">
                          <i class="bi bi-arrow-counterclockwise"></i> Return
                        </button>
                      </form>
                    <?php else: ?>
                      <span class="text-muted small">Returned on <?= aafc_h($row['returned_at']) ?></span>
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