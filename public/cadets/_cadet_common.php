<?php
if (!defined('AAFC_CADET_COMMON_LOADED')) {
define('AAFC_CADET_COMMON_LOADED', true);

$APP_ROOT = realpath(__DIR__ . '/../../');
if (!$APP_ROOT) { die('APP_ROOT not found.'); }

require_once $APP_ROOT . '/config.php';
require_once $APP_ROOT . '/includes/db.php';
require_once $APP_ROOT . '/includes/functions.php';
require_once $APP_ROOT . '/includes/site_settings.php';

if (function_exists('require_login')) { require_login(); }

function cad_h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function cad_get(string $k, $default=null) { return $_GET[$k] ?? $default; }
function cad_post(string $k, $default=null) { return $_POST[$k] ?? $default; }
function cad_is_post(): bool { return (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'); }
function cad_num_or_null($v) {
  if ($v === null) return null;
  $v = trim((string)$v);
  if ($v === '' || !is_numeric($v)) return null;
  return (float)$v;
}
function cad_table_exists(PDO $pdo, string $table): bool {
  try { $st = $pdo->prepare('SHOW TABLES LIKE ?'); $st->execute([$table]); return (bool)$st->fetchColumn(); }
  catch (Exception $e) { return false; }
}
function cad_col_exists(PDO $pdo, string $table, string $col): bool {
  try { $st = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?"); $st->execute([$col]); return (bool)$st->fetch(PDO::FETCH_ASSOC); }
  catch (Exception $e) { return false; }
}
function cad_has_returned_at(PDO $pdo, string $table='issues'): bool { return cad_col_exists($pdo, $table, 'returned_at'); }
function cad_now_expr(): string { return 'NOW()'; }

function cad_load_cadet(PDO $pdo, int $cadetId): array {
  $stmt = $pdo->prepare('SELECT * FROM cadets WHERE id = ? LIMIT 1');
  $stmt->execute([$cadetId]);
  $cadet = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$cadet) { http_response_code(404); die('Cadet not found.'); }
  return $cadet;
}
function cad_cadet_name(array $cadet): string {
  $name = trim((string)($cadet['name'] ?? ''));
  if ($name === '') $name = trim((string)($cadet['first_name'] ?? '') . ' ' . (string)($cadet['last_name'] ?? ''));
  return $name;
}
function cad_cadet_context(PDO $pdo, int $cadetId): array {
  $cadet = cad_load_cadet($pdo, $cadetId);
  $requestCount = 0;
  $pendingAuditCount = 0;
  $issuedCount = 0;
  if (cad_table_exists($pdo, 'requests')) {
    try {
      $st = $pdo->prepare("SELECT COUNT(*) FROM requests WHERE cadet_id = ?");
      $st->execute([$cadetId]);
      $requestCount = (int)$st->fetchColumn();
    } catch (Exception $e) {}
  }
  if (cad_table_exists($pdo, 'audits')) {
    try {
      $st = $pdo->prepare("SELECT COUNT(*) FROM audits WHERE cadet_id = ? AND status = 'pending'");
      $st->execute([$cadetId]);
      $pendingAuditCount = (int)$st->fetchColumn();
    } catch (Exception $e) {}
  }
  if (cad_table_exists($pdo, 'issues')) {
    try {
      $sql = 'SELECT COUNT(*) FROM issues WHERE cadet_id = ?';
      if (cad_has_returned_at($pdo)) $sql .= ' AND returned_at IS NULL';
      $st = $pdo->prepare($sql);
      $st->execute([$cadetId]);
      $issuedCount = (int)$st->fetchColumn();
    } catch (Exception $e) {}
  }
  return [$cadet, $requestCount, $pendingAuditCount, $issuedCount];
}

function cad_page_header(string $title, int $cadetId, array $cadet, int $requestCount, int $pendingAuditCount, int $issuedCount) {
  $cadetName = cad_cadet_name($cadet);
  ?>
  <div class="container-xxl py-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
      <div>
        <h1 class="h3 mb-0"><?= cad_h($title) ?></h1>
        <div class="text-muted small"><?= cad_h($cadetName) ?> • Rank: <?= cad_h($cadet['rank'] ?? '') ?> • Cadet ID: <?= cad_h($cadet['cadet_id'] ?? '') ?></div>
      </div>
      <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/cadets/list.php">Back</a>
        <a class="btn btn-outline-dark" href="<?= BASE_URL ?>/cadets/view.php?id=<?= (int)$cadetId ?>">Overview</a>
        <a class="btn btn-outline-primary" href="<?= BASE_URL ?>/cadets/requests.php?cadet_id=<?= (int)$cadetId ?>">Requests <span class="badge text-bg-primary ms-1"><?= (int)$requestCount ?></span></a>
        <a class="btn btn-outline-warning" href="<?= BASE_URL ?>/cadets/audits.php?cadet_id=<?= (int)$cadetId ?>">Audits <span class="badge text-bg-warning ms-1"><?= (int)$pendingAuditCount ?></span></a>
        <a class="btn btn-outline-success" href="<?= BASE_URL ?>/cadets/issued.php?cadet_id=<?= (int)$cadetId ?>">Issued <span class="badge text-bg-success ms-1"><?= (int)$issuedCount ?></span></a>
      </div>
    </div>
  <?php
}

function cad_height_code($height_cm): string {
  if ($height_cm === null) return '';
  $h = (float)$height_cm;
  if ($h < 170) return 'S';
  if ($h <= 183) return 'R';
  return 'L';
}
function cad_inseam_code($inseam_cm): string {
  if ($inseam_cm === null) return '';
  $i = (float)$inseam_cm;
  if ($i < 72) return 'S';
  if ($i <= 82) return 'R';
  return 'L';
}
function cad_cbw_code($cbw_cm, $height_cm=null): string {
  if ($cbw_cm === null || $cbw_cm === '') return $height_cm !== null ? cad_height_code($height_cm) : '';
  $c = (float)$cbw_cm;
  if ($c < 78) return 'S';
  if ($c <= 88) return 'R';
  return 'L';
}
function cad_cm_to_inches($cm): ?float {
  if ($cm === null || $cm === '' || !is_numeric($cm)) return null;
  return round(((float)$cm) / 2.54, 1);
}
function cad_is_gpu_field_trouser(string $itemName): bool {
  $n = strtolower($itemName);
  return strpos($n, 'trousers') !== false && strpos($n, 'camouflage') !== false && strpos($n, 'gpuaf') !== false;
}
function cad_gpu_length_code($inseam_cm): string {
  if ($inseam_cm === null || $inseam_cm === '' || !is_numeric($inseam_cm)) return 'R';
  $i = (float)$inseam_cm;
  if ($i < 68) return 'XS';
  if ($i < 74) return 'S';
  if ($i <= 82) return 'R';
  if ($i <= 88) return 'L';
  return 'XL';
}
function cad_item_needs_height_len(string $itemName): bool {
  $n = strtolower($itemName); return strpos($n, 'coat') !== false || strpos($n, 'jacket') !== false;
}
function cad_item_needs_inseam_len(string $itemName): bool {
  $n = strtolower($itemName); return strpos($n, 'trouser') !== false || strpos($n, 'trousers') !== false || strpos($n, 'pant') !== false || strpos($n, 'pants') !== false;
}
function cad_item_needs_cbw_len(string $itemName): bool {
  return strpos(strtolower($itemName), 'shirt') !== false;
}
function cad_build_size_label(string $itemName, string $baseSize, $inseam_cm, $height_cm, $cbw_cm, $waist_cm = null): string {
  $baseSize = trim($baseSize);
  if ($baseSize === '') return '';
  if (cad_is_gpu_field_trouser($itemName)) {
    $waistIn = cad_cm_to_inches($waist_cm);
    $lenCode = cad_gpu_length_code($inseam_cm);
    if ($waistIn !== null) return ((int) round($waistIn)) . $lenCode;
    return $baseSize;
  }
  $last2 = strtoupper(substr($baseSize, -2));
  $last = strtoupper(substr($baseSize, -1));
  if (in_array($last2, ['XS','XL'], true) || in_array($last, ['S','R','L'], true)) return $baseSize;
  $lower = strtolower($itemName);
  if (strpos($lower, 'boot') !== false || strpos($lower, 'shoe') !== false) return $baseSize;
  if (cad_item_needs_cbw_len($itemName)) { $code = cad_cbw_code($cbw_cm, $height_cm); return $code ? ($baseSize . $code) : $baseSize; }
  if (cad_item_needs_height_len($itemName)) { $code = cad_height_code($height_cm); return $code ? ($baseSize . $code) : $baseSize; }
  if (cad_item_needs_inseam_len($itemName)) { $code = cad_inseam_code($inseam_cm); return $code ? ($baseSize . $code) : $baseSize; }
  return $baseSize;
}
function cad_find_stock(PDO $pdo, string $itemName, string $sizeLabel): ?array {
  $itemName = trim($itemName); $sizeLabel = trim($sizeLabel); if ($itemName === '') return null;
  if ($sizeLabel !== '') {
    $q = $pdo->prepare('SELECT id, name, size, stock_qty FROM items WHERE name = ? AND size = ? LIMIT 1');
    $q->execute([$itemName, $sizeLabel]); $row = $q->fetch(PDO::FETCH_ASSOC); if ($row) return $row;
  }
  if ($sizeLabel === '') {
    $q = $pdo->prepare('SELECT id, name, size, stock_qty FROM items WHERE name = ? LIMIT 1');
    $q->execute([$itemName]); $row = $q->fetch(PDO::FETCH_ASSOC); if ($row) return $row;
  }
  $alts = [];
  $upper = strtoupper($sizeLabel);
  if (preg_match('/^(\d+)(XS|S|R|L|XL)$/', $upper, $m)) {
    $stem = $m[1]; $suffix = $m[2];
    $order = ['XS','S','R','L','XL'];
    $idx = array_search($suffix, $order, true);
    if ($idx !== false) {
      foreach ($order as $i => $code) if ($i !== $idx) $alts[] = $stem . $code;
    }
  } elseif (in_array(substr($upper, -1), ['S','R','L'], true)) {
    $stem = substr($upper, 0, -1);
    foreach (['R','S','L'] as $code) if ($stem . $code !== $upper) $alts[] = $stem . $code;
  }
  foreach ($alts as $alt) {
    $q = $pdo->prepare('SELECT id, name, size, stock_qty FROM items WHERE name = ? AND size = ? LIMIT 1');
    $q->execute([$itemName, $alt]); $row = $q->fetch(PDO::FETCH_ASSOC); if ($row) return $row;
  }
  return null;
}
function cad_find_closest_gpu_stock(PDO $pdo, string $itemName, string $wantedSize): ?array {
  $wantedSize = strtoupper(trim($wantedSize));
  if (!preg_match('/^(\d+)(XS|S|R|L|XL)$/', $wantedSize, $m)) return null;
  $wantedWaist = (int)$m[1]; $wantedLen = $m[2];
  $lenRank = ['XS'=>0,'S'=>1,'R'=>2,'L'=>3,'XL'=>4];
  $q = $pdo->prepare("SELECT id, name, size, stock_qty FROM items WHERE name = ? AND size REGEXP '^[0-9]+(XS|S|R|L|XL)$' ORDER BY size");
  $q->execute([$itemName]);
  $rows = $q->fetchAll(PDO::FETCH_ASSOC) ?: [];
  $best = null; $bestScore = null;
  foreach ($rows as $row) {
    $size = strtoupper(trim((string)($row['size'] ?? '')));
    if (!preg_match('/^(\d+)(XS|S|R|L|XL)$/', $size, $sm)) continue;
    $stockWaist = (int)$sm[1]; $stockLen = $sm[2];
    $score = abs($stockWaist - $wantedWaist) * 10 + abs(($lenRank[$stockLen] ?? 99) - ($lenRank[$wantedLen] ?? 99));
    if ($best === null || $score < $bestScore) { $best = $row; $bestScore = $score; }
  }
  return $best;
}
function cad_map_for(PDO $pdo, string $measurement, $value): array {
  if ($value === null || !cad_table_exists($pdo, 'size_map')) return [];
  $val = (float)$value;
  $st = $pdo->prepare("SELECT uniform_item, size_label, item_id FROM size_map WHERE measurement = ? AND ? >= range_min AND ? <= range_max ORDER BY uniform_item ASC, range_min ASC");
  $st->execute([$measurement, $val, $val]);
  return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
}
function cad_active_issue_exists(PDO $pdo, int $cadetId, string $itemName): bool {
  if (!cad_table_exists($pdo, 'issues')) return false;
  $sql = 'SELECT COUNT(*) FROM issues i JOIN items it ON it.id = i.item_id WHERE i.cadet_id = ? AND it.name = ?';
  if (cad_has_returned_at($pdo)) $sql .= ' AND i.returned_at IS NULL';
  $st = $pdo->prepare($sql); $st->execute([$cadetId, $itemName]);
  return ((int)$st->fetchColumn()) > 0;
}
function cad_recommendations(PDO $pdo, array $cadet): array {
  $id = (int)($cadet['id'] ?? 0);
  $gender = strtolower(trim((string)($cadet['gender'] ?? $cadet['sex'] ?? '')));
  $isFemale = in_array($gender, ['female','f','woman','women'], true);
  $isMale = in_array($gender, ['male','m','man','men'], true);
  $head = cad_num_or_null($cadet['head'] ?? null);
  $cbw = cad_num_or_null($cadet['cbw'] ?? null);
  $chest = cad_num_or_null($cadet['chest'] ?? null);
  $waist = cad_num_or_null($cadet['waist'] ?? null);
  $inseam = cad_num_or_null($cadet['inseam'] ?? null);
  $shoe_size = cad_num_or_null($cadet['shoe_size'] ?? $cadet['shoe'] ?? null);
  $neck = cad_num_or_null($cadet['neck'] ?? null);
  $height_cm = cad_num_or_null($cadet['height'] ?? $cadet['height_cm'] ?? null);

  $waist_maps = cad_map_for($pdo, 'waist', $waist);
  $gpu_waist_maps = [];
  $waist_in = cad_cm_to_inches($waist);
  if ($waist_in !== null && cad_table_exists($pdo, 'size_map')) {
    $st = $pdo->prepare("SELECT uniform_item, size_label, item_id FROM size_map WHERE measurement = 'waist' AND ? >= range_min AND ? <= range_max AND LOWER(uniform_item) LIKE '%trousers%' AND LOWER(uniform_item) LIKE '%camouflage%' AND LOWER(uniform_item) LIKE '%gpuaf%' ORDER BY uniform_item ASC, range_min ASC");
    $st->execute([$waist_in, $waist_in]);
    $gpu_waist_maps = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
  }
  $maps = array_merge(cad_map_for($pdo, 'neck', $neck), cad_map_for($pdo, 'cbw', $cbw), cad_map_for($pdo, 'chest', $chest), $waist_maps, $gpu_waist_maps, cad_map_for($pdo, 'inseam', $inseam), cad_map_for($pdo, 'head', $head), cad_map_for($pdo, 'shoe_size', $shoe_size));

  if (!empty($maps) && ($isFemale || $isMale)) {
    $preferred = []; $fallback = [];
    foreach ($maps as $m) {
      $u = strtolower((string)($m['uniform_item'] ?? ''));
      $looksFemale = strpos($u, 'women') !== false || strpos($u, 'woman') !== false;
      $looksMale = strpos($u, 'men') !== false || strpos($u, 'man') !== false;
      if ($isFemale) { if ($looksFemale) $preferred[] = $m; else $fallback[] = $m; }
      elseif ($isMale) { if ($looksMale) $preferred[] = $m; else $fallback[] = $m; }
    }
    if ($preferred) $maps = array_merge($preferred, $fallback);
  }

  $seen = []; $recommendations = [];
  foreach ($maps as $m) {
    $uniformItem = trim((string)($m['uniform_item'] ?? ''));
    if ($uniformItem === '') continue;
    if (cad_active_issue_exists($pdo, $id, $uniformItem)) continue;
    $baseSize = trim((string)($m['size_label'] ?? ''));
    $dedupeKey = strtolower($uniformItem);
    if (isset($seen[$dedupeKey])) continue;
    $seen[$dedupeKey] = true;
    $sizeLabel = cad_build_size_label($uniformItem, $baseSize, $inseam, $height_cm, $cbw, $waist);
    $calculatedSize = $sizeLabel;
    $closestNote = '';
    $itemId = (int)($m['item_id'] ?? 0);
    $stockQty = 0;
    $stock = null;
    if ($itemId > 0) {
      $it = $pdo->prepare('SELECT id, name, size, stock_qty FROM items WHERE id = ? LIMIT 1');
      $it->execute([$itemId]);
      $row = $it->fetch(PDO::FETCH_ASSOC);
      if ($row) {
        if ($sizeLabel !== '' && !empty($row['size']) && (string)$row['size'] !== $sizeLabel) {
          $stock = cad_find_stock($pdo, $uniformItem, $sizeLabel);
        } else {
          $stock = $row;
          if ($sizeLabel === '' && !empty($row['size'])) $sizeLabel = (string)$row['size'];
        }
      }
    }
    if (!$stock) $stock = cad_find_stock($pdo, $uniformItem, $sizeLabel);
    if (!$stock && cad_is_gpu_field_trouser($uniformItem)) {
      $stock = cad_find_closest_gpu_stock($pdo, $uniformItem, $sizeLabel);
      if ($stock) $closestNote = 'Closest stocked size';
    }
    if ($stock) {
      $itemId = (int)$stock['id'];
      $stockQty = (int)$stock['stock_qty'];
      $sizeLabel = (string)($stock['size'] ?? $sizeLabel);
    }
    $recommendations[] = [
      'uniform_item' => $uniformItem,
      'size_label' => $sizeLabel,
      'calculated_size' => $calculatedSize,
      'closest_note' => $closestNote,
      'item_id' => $itemId,
      'stock_qty' => $stockQty,
    ];
  }
  return $recommendations;
}

function cad_readiness(PDO $pdo, array $cadet, array $recommendations): array {
  $required = count($recommendations);
  $issued = 0;
  if (cad_table_exists($pdo, 'issues')) {
    foreach ($recommendations as $r) {
      if (cad_active_issue_exists($pdo, (int)$cadet['id'], (string)$r['uniform_item'])) $issued++;
    }
  }
  $missing = max(0, $required - $issued);
  $percent = $required > 0 ? (int)round(($issued / $required) * 100) : 100;
  $label = $percent >= 100 ? 'Fully kitted out' : ($percent >= 80 ? 'Almost complete' : ($percent >= 50 ? 'In progress' : 'Getting started'));
  return compact('required','issued','missing','percent','label');
}

function cad_issued_rows(PDO $pdo, int $cadetId): array {
  if (!cad_table_exists($pdo, 'issues')) return [];
  $sql = 'SELECT i.id, COALESCE(i.size_label, it.size, "") AS size_label, COALESCE(i.qty,1) AS qty, i.issued_at, '.(cad_has_returned_at($pdo)?'i.returned_at, ':'NULL AS returned_at, ').' it.name AS item_name FROM issues i JOIN items it ON it.id = i.item_id WHERE i.cadet_id = ? ORDER BY i.issued_at DESC, i.id DESC';
  $st = $pdo->prepare($sql); $st->execute([$cadetId]);
  return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function cad_status_badge(string $status): string {
  $status = strtolower(trim($status));
  if ($status === 'approved' || $status === 'issued') return 'success';
  if ($status === 'rejected' || $status === 'returned') return 'danger';
  if ($status === 'pending') return 'warning';
  return 'secondary';
}

}
?>