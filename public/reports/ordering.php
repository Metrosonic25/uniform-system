<?php
$APP_ROOT = realpath(__DIR__ . '/../../');
if (!$APP_ROOT) { die("APP_ROOT not found."); }

require_once $APP_ROOT . '/config.php';
require_once $APP_ROOT . '/includes/db.php';
require_once $APP_ROOT . '/includes/functions.php';

if (function_exists('require_login')) {
    require_login();
}

$driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

function ord_h($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function ord_now_sql(string $driver): string {
    return $driver === 'sqlite' ? "datetime('now')" : "NOW()";
}

function ord_table_exists(PDO $pdo, string $table): bool {
    try {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $st = $pdo->prepare("SELECT name FROM sqlite_master WHERE type='table' AND name = ?");
            $st->execute([$table]);
            return (bool)$st->fetchColumn();
        }
        $st = $pdo->prepare("SHOW TABLES LIKE ?");
        $st->execute([$table]);
        return (bool)$st->fetchColumn();
    } catch (Exception $e) {
        return false;
    }
}

function ord_col_exists(PDO $pdo, string $table, string $col): bool {
    try {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $st = $pdo->query("PRAGMA table_info(`$table`)");
            $cols = $st ? $st->fetchAll(PDO::FETCH_ASSOC) : [];
            foreach ($cols as $c) {
                if (($c['name'] ?? '') === $col) return true;
            }
            return false;
        }
        $st = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $st->execute([$col]);
        return (bool)$st->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return false;
    }
}

function ord_num_or_null($v) {
    if ($v === null) return null;
    $v = trim((string)$v);
    if ($v === '' || !is_numeric($v)) return null;
    return (float)$v;
}

function ord_normalise_key(string $item, string $size = ''): string {
    return mb_strtolower(trim($item)) . '|' . mb_strtolower(trim($size));
}

function ord_ensure_tracking_table(PDO $pdo): void {
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

    if (!ord_table_exists($pdo, 'order_tracking')) {
        if ($driver === 'sqlite') {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS order_tracking (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    item_name TEXT NOT NULL,
                    item_size TEXT DEFAULT '',
                    status TEXT NOT NULL DEFAULT 'open',
                    ordered_at TEXT NULL,
                    received_at TEXT NULL,
                    notes TEXT NULL,
                    updated_at TEXT NULL
                )
            ");
            $pdo->exec("CREATE UNIQUE INDEX IF NOT EXISTS idx_order_tracking_item_size ON order_tracking(item_name, item_size)");
        } else {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS order_tracking (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    item_name VARCHAR(255) NOT NULL,
                    item_size VARCHAR(100) DEFAULT '',
                    status VARCHAR(30) NOT NULL DEFAULT 'open',
                    ordered_at DATETIME NULL,
                    received_at DATETIME NULL,
                    notes TEXT NULL,
                    updated_at DATETIME NULL,
                    UNIQUE KEY idx_order_tracking_item_size (item_name, item_size)
                )
            ");
        }
    }

    if (!ord_col_exists($pdo, 'order_tracking', 'status')) {
        $pdo->exec("ALTER TABLE order_tracking ADD COLUMN status " . ($driver === 'sqlite' ? "TEXT NOT NULL DEFAULT 'open'" : "VARCHAR(30) NOT NULL DEFAULT 'open'"));
    }
    if (!ord_col_exists($pdo, 'order_tracking', 'ordered_at')) {
        $pdo->exec("ALTER TABLE order_tracking ADD COLUMN ordered_at " . ($driver === 'sqlite' ? "TEXT NULL" : "DATETIME NULL"));
    }
    if (!ord_col_exists($pdo, 'order_tracking', 'received_at')) {
        $pdo->exec("ALTER TABLE order_tracking ADD COLUMN received_at " . ($driver === 'sqlite' ? "TEXT NULL" : "DATETIME NULL"));
    }
    if (!ord_col_exists($pdo, 'order_tracking', 'notes')) {
        $pdo->exec("ALTER TABLE order_tracking ADD COLUMN notes TEXT NULL");
    }
    if (!ord_col_exists($pdo, 'order_tracking', 'updated_at')) {
        $pdo->exec("ALTER TABLE order_tracking ADD COLUMN updated_at " . ($driver === 'sqlite' ? "TEXT NULL" : "DATETIME NULL"));
    }
}

function ord_upsert_tracking(PDO $pdo, string $itemName, string $itemSize, string $status, string $notes = ''): void {
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $now = ord_now_sql($driver);

    if ($driver === 'sqlite') {
        if ($status === 'ordered') {
            $sql = "
                INSERT INTO order_tracking (item_name, item_size, status, ordered_at, updated_at, notes)
                VALUES (?, ?, 'ordered', $now, $now, ?)
                ON CONFLICT(item_name, item_size) DO UPDATE SET
                    status='ordered',
                    ordered_at=COALESCE(order_tracking.ordered_at, $now),
                    updated_at=$now,
                    notes=excluded.notes
            ";
            $pdo->prepare($sql)->execute([$itemName, $itemSize, $notes]);
        } elseif ($status === 'received') {
            $sql = "
                INSERT INTO order_tracking (item_name, item_size, status, ordered_at, received_at, updated_at, notes)
                VALUES (?, ?, 'received', $now, $now, $now, ?)
                ON CONFLICT(item_name, item_size) DO UPDATE SET
                    status='received',
                    ordered_at=COALESCE(order_tracking.ordered_at, $now),
                    received_at=$now,
                    updated_at=$now,
                    notes=excluded.notes
            ";
            $pdo->prepare($sql)->execute([$itemName, $itemSize, $notes]);
        } else {
            $sql = "
                INSERT INTO order_tracking (item_name, item_size, status, updated_at, notes)
                VALUES (?, ?, 'open', $now, ?)
                ON CONFLICT(item_name, item_size) DO UPDATE SET
                    status='open',
                    updated_at=$now,
                    notes=excluded.notes
            ";
            $pdo->prepare($sql)->execute([$itemName, $itemSize, $notes]);
        }
    } else {
        if ($status === 'ordered') {
            $sql = "
                INSERT INTO order_tracking (item_name, item_size, status, ordered_at, updated_at, notes)
                VALUES (?, ?, 'ordered', $now, $now, ?)
                ON DUPLICATE KEY UPDATE
                    status='ordered',
                    ordered_at=COALESCE(ordered_at, $now),
                    updated_at=$now,
                    notes=VALUES(notes)
            ";
            $pdo->prepare($sql)->execute([$itemName, $itemSize, $notes]);
        } elseif ($status === 'received') {
            $sql = "
                INSERT INTO order_tracking (item_name, item_size, status, ordered_at, received_at, updated_at, notes)
                VALUES (?, ?, 'received', $now, $now, $now, ?)
                ON DUPLICATE KEY UPDATE
                    status='received',
                    ordered_at=COALESCE(ordered_at, $now),
                    received_at=$now,
                    updated_at=$now,
                    notes=VALUES(notes)
            ";
            $pdo->prepare($sql)->execute([$itemName, $itemSize, $notes]);
        } else {
            $sql = "
                INSERT INTO order_tracking (item_name, item_size, status, updated_at, notes)
                VALUES (?, ?, 'open', $now, ?)
                ON DUPLICATE KEY UPDATE
                    status='open',
                    updated_at=$now,
                    notes=VALUES(notes)
            ";
            $pdo->prepare($sql)->execute([$itemName, $itemSize, $notes]);
        }
    }
}

function ord_get_tracking_map(PDO $pdo): array {
    if (!ord_table_exists($pdo, 'order_tracking')) return [];
    $rows = $pdo->query("SELECT item_name, COALESCE(item_size,'') AS item_size, COALESCE(status,'open') AS status, COALESCE(notes,'') AS notes, ordered_at, received_at FROM order_tracking")
        ->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $map = [];
    foreach ($rows as $r) {
        $map[ord_normalise_key((string)$r['item_name'], (string)$r['item_size'])] = $r;
    }
    return $map;
}

function ord_height_code($height_cm): string {
    if ($height_cm === null) return '';
    $h = (float)$height_cm;
    if ($h < 170) return 'S';
    if ($h <= 183) return 'R';
    return 'L';
}

function ord_inseam_code($inseam_cm): string {
    if ($inseam_cm === null) return '';
    $i = (float)$inseam_cm;
    if ($i < 72) return 'S';
    if ($i <= 82) return 'R';
    return 'L';
}

function ord_cbw_code($cbw_cm, $height_cm = null): string {
    if ($cbw_cm === null || $cbw_cm === '') return $height_cm !== null ? ord_height_code($height_cm) : '';
    $c = (float)$cbw_cm;
    if ($c < 78) return 'S';
    if ($c <= 88) return 'R';
    return 'L';
}

function ord_item_needs_height_len(string $itemName): bool {
    $n = strtolower($itemName);
    return (strpos($n, 'coat') !== false) || (strpos($n, 'jacket') !== false);
}

function ord_item_needs_inseam_len(string $itemName): bool {
    $n = strtolower($itemName);
    return (strpos($n, 'trouser') !== false) || (strpos($n, 'trousers') !== false) ||
           (strpos($n, 'pant') !== false) || (strpos($n, 'pants') !== false);
}

function ord_item_needs_cbw_len(string $itemName): bool {
    return strpos(strtolower($itemName), 'shirt') !== false;
}

function ord_build_size_label(string $itemName, string $baseSize, $inseam_cm, $height_cm, $cbw_cm): string {
    $baseSize = trim($baseSize);
    if ($baseSize === '') return '';

    $last = strtoupper(substr($baseSize, -1));
    if (in_array($last, ['S','R','L'], true)) return $baseSize;

    $lower = strtolower($itemName);
    if (strpos($lower, 'boot') !== false || strpos($lower, 'shoe') !== false) return $baseSize;

    if (ord_item_needs_cbw_len($itemName)) {
        $code = ord_cbw_code($cbw_cm, $height_cm);
        return $code ? ($baseSize . $code) : $baseSize;
    }
    if (ord_item_needs_height_len($itemName)) {
        $code = ord_height_code($height_cm);
        return $code ? ($baseSize . $code) : $baseSize;
    }
    if (ord_item_needs_inseam_len($itemName)) {
        $code = ord_inseam_code($inseam_cm);
        return $code ? ($baseSize . $code) : $baseSize;
    }
    return $baseSize;
}

function ord_find_stock(PDO $pdo, string $itemName, string $sizeLabel): ?array {
    $itemName = trim($itemName);
    $sizeLabel = trim($sizeLabel);
    if ($itemName === '') return null;

    if ($sizeLabel !== '') {
        $q = $pdo->prepare("SELECT id, name, size, stock_qty FROM items WHERE name = ? AND size = ? LIMIT 1");
        $q->execute([$itemName, $sizeLabel]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        if ($row) return $row;
    }

    if ($sizeLabel === '') {
        $q = $pdo->prepare("SELECT id, name, size, stock_qty FROM items WHERE name = ? LIMIT 1");
        $q->execute([$itemName]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        if ($row) return $row;
    }

    $alts = [];
    $last = strtoupper(substr($sizeLabel, -1));
    if (in_array($last, ['S','R','L'], true)) {
        $stem = substr($sizeLabel, 0, -1);
        if ($last === 'R') $alts = [$stem . 'S', $stem . 'L'];
        if ($last === 'S') $alts = [$stem . 'R', $stem . 'L'];
        if ($last === 'L') $alts = [$stem . 'R', $stem . 'S'];
    }

    foreach ($alts as $alt) {
        $q = $pdo->prepare("SELECT id, name, size, stock_qty FROM items WHERE name = ? AND size = ? LIMIT 1");
        $q->execute([$itemName, $alt]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        if ($row) return $row;
    }

    return null;
}

function ord_map_for(PDO $pdo, string $measurement, $value): array {
    if ($value === null) return [];
    $val = (float)$value;
    if (!ord_table_exists($pdo, 'size_map')) return [];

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

function ord_cadet_has_issue(PDO $pdo, int $cadetId, string $itemName, string $sizeLabel = ''): bool {
    if (!ord_table_exists($pdo, 'issues')) return false;
    $hasSizeLabel = ord_col_exists($pdo, 'issues', 'size_label');

    if ($hasSizeLabel) {
        $st = $pdo->prepare("
            SELECT COUNT(*)
            FROM issues i
            JOIN items it ON it.id = i.item_id
            WHERE i.cadet_id = ?
              AND i.returned_at IS NULL
              AND LOWER(TRIM(it.name)) = LOWER(TRIM(?))
              AND LOWER(TRIM(COALESCE(i.size_label, it.size, ''))) = LOWER(TRIM(COALESCE(?, '')))
        ");
        $st->execute([$cadetId, $itemName, $sizeLabel]);
        return ((int)$st->fetchColumn()) > 0;
    }

    $st = $pdo->prepare("
        SELECT COUNT(*)
        FROM issues i
        JOIN items it ON it.id = i.item_id
        WHERE i.cadet_id = ?
          AND i.returned_at IS NULL
          AND LOWER(TRIM(it.name)) = LOWER(TRIM(?))
          AND LOWER(TRIM(COALESCE(it.size, ''))) = LOWER(TRIM(COALESCE(?, '')))
    ");
    $st->execute([$cadetId, $itemName, $sizeLabel]);
    return ((int)$st->fetchColumn()) > 0;
}

function ord_issued_rows_for_cadet(PDO $pdo, int $cadetId): array {
    if (!ord_table_exists($pdo, 'issues')) return [];
    $st = $pdo->prepare("
        SELECT it.name AS item_name, COALESCE(it.size,'') AS item_size
        FROM issues i
        JOIN items it ON it.id = i.item_id
        WHERE i.cadet_id = ?
          AND i.returned_at IS NULL
        ORDER BY it.name, it.size
    ");
    $st->execute([$cadetId]);
    return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

ord_ensure_tracking_table($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['track_action'] ?? '';
    $itemName = trim((string)($_POST['item_name'] ?? ''));
    $itemSize = trim((string)($_POST['item_size'] ?? ''));
    $notes = trim((string)($_POST['notes'] ?? ''));

    if ($itemName !== '' && in_array($action, ['open', 'ordered', 'received'], true)) {
        ord_upsert_tracking($pdo, $itemName, $itemSize, $action, $notes);
    }

    $qs = $_GET;
    $redirect = basename($_SERVER['PHP_SELF']);
    if (!empty($qs)) {
        $redirect .= '?' . http_build_query($qs);
    }
    header("Location: $redirect");
    exit;
}

$year = $_GET['year'] ?? 'all';
$cadet_filter = $_GET['cadet'] ?? 'all';
$item_filter = $_GET['item'] ?? 'all';
$only_to_order = isset($_GET['only_to_order']) ? 1 : 0;
$status_filter = $_GET['status'] ?? 'all';

/* Filter options */
$yearOptions = [];
if (ord_col_exists($pdo, 'cadets', 'intake_year')) {
    $st = $pdo->query("
        SELECT DISTINCT intake_year
        FROM cadets
        WHERE intake_year IS NOT NULL
          AND TRIM(intake_year) <> ''
        ORDER BY intake_year DESC
    ");
    $yearOptions = $st ? $st->fetchAll(PDO::FETCH_COLUMN) : [];
}

$cadetOptSql = "SELECT id, name FROM cadets WHERE 1=1";
$cadetOptParams = [];
if ($year !== 'all' && ord_col_exists($pdo, 'cadets', 'intake_year')) {
    $cadetOptSql .= " AND intake_year = ?";
    $cadetOptParams[] = $year;
}
$cadetOptSql .= " ORDER BY name";
$st = $pdo->prepare($cadetOptSql);
$st->execute($cadetOptParams);
$cadetOptions = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

if ($cadet_filter !== 'all') {
    $valid = false;
    foreach ($cadetOptions as $opt) {
        if ((string)$opt['id'] === (string)$cadet_filter) { $valid = true; break; }
    }
    if (!$valid) $cadet_filter = 'all';
}

$itemOptions = [];
if (ord_table_exists($pdo, 'items')) {
    $st = $pdo->query("SELECT DISTINCT name FROM items WHERE name IS NOT NULL AND TRIM(name) <> '' ORDER BY name");
    $itemOptions = $st ? $st->fetchAll(PDO::FETCH_COLUMN) : [];
}

/* Load cadets */
$sql = "SELECT * FROM cadets WHERE 1=1";
$params = [];
if ($year !== 'all' && ord_col_exists($pdo, 'cadets', 'intake_year')) {
    $sql .= " AND intake_year = ?";
    $params[] = $year;
}
if ($cadet_filter !== 'all') {
    $sql .= " AND id = ?";
    $params[] = (int)$cadet_filter;
}
$sql .= " ORDER BY name";
$st = $pdo->prepare($sql);
$st->execute($params);
$cadets = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

/* Build recommendations */
$neededMap = [];
$issuedByCadet = [];

foreach ($cadets as $cadet) {
    $cadetId = (int)($cadet['id'] ?? 0);
    if ($cadetId <= 0) continue;

    $head      = ord_num_or_null($cadet['head'] ?? null);
    $cbw       = ord_num_or_null($cadet['cbw'] ?? null);
    $chest     = ord_num_or_null($cadet['chest'] ?? null);
    $waist     = ord_num_or_null($cadet['waist'] ?? null);
    $inseam    = ord_num_or_null($cadet['inseam'] ?? null);
    $shoe_size = ord_num_or_null($cadet['shoe_size'] ?? $cadet['shoe'] ?? null);
    $neck      = ord_num_or_null($cadet['neck'] ?? null);
    $height_cm = ord_num_or_null($cadet['height'] ?? $cadet['height_cm'] ?? null);

    $maps = array_merge(
        ord_map_for($pdo, 'neck', $neck),
        ord_map_for($pdo, 'cbw', $cbw),
        ord_map_for($pdo, 'chest', $chest),
        ord_map_for($pdo, 'waist', $waist),
        ord_map_for($pdo, 'inseam', $inseam),
        ord_map_for($pdo, 'head', $head),
        ord_map_for($pdo, 'shoe_size', $shoe_size)
    );

    $seenCadet = [];
    foreach ($maps as $m) {
        $itemName = trim((string)($m['uniform_item'] ?? ''));
        $baseSize = trim((string)($m['size_label'] ?? ''));
        if ($itemName === '') continue;
        if ($item_filter !== 'all' && strcasecmp($itemName, $item_filter) !== 0) continue;

        $finalSize = ord_build_size_label($itemName, $baseSize, $inseam, $height_cm, $cbw);
        $stockRow = ord_find_stock($pdo, $itemName, $finalSize);
        if ($stockRow && $finalSize === '' && !empty($stockRow['size'])) $finalSize = (string)$stockRow['size'];

        $cadetItemKey = ord_normalise_key($itemName, $finalSize);
        if (isset($seenCadet[$cadetItemKey])) continue;
        $seenCadet[$cadetItemKey] = true;

        if (ord_cadet_has_issue($pdo, $cadetId, $itemName, $finalSize)) continue;

        $entryKey = $cadetId . '|' . $cadetItemKey;
        $neededMap[$entryKey] = [
            'cadet_id' => $cadetId,
            'name' => (string)($cadet['name'] ?? ''),
            'rank' => (string)($cadet['rank'] ?? ''),
            'cadet_number' => (string)($cadet['cadet_id'] ?? ''),
            'item_name' => $itemName,
            'item_size' => $finalSize,
            'qty' => 1,
        ];
    }

    $issuedByCadet[$cadetId] = ord_issued_rows_for_cadet($pdo, $cadetId);
}

/* Add requests */
if (ord_table_exists($pdo, 'requests')) {
    $reqSql = "
        SELECT
            r.cadet_id,
            c.name,
            c.rank,
            c.cadet_id AS cadet_number,
            r.item_name,
            COALESCE(r.size, '') AS item_size,
            COALESCE(r.qty, 1) AS qty
        FROM requests r
        JOIN cadets c ON c.id = r.cadet_id
        WHERE r.status IN ('pending', 'approved')
    ";
    $reqParams = [];
    if ($year !== 'all' && ord_col_exists($pdo, 'cadets', 'intake_year')) {
        $reqSql .= " AND c.intake_year = ?";
        $reqParams[] = $year;
    }
    if ($cadet_filter !== 'all') {
        $reqSql .= " AND c.id = ?";
        $reqParams[] = (int)$cadet_filter;
    }
    if ($item_filter !== 'all') {
        $reqSql .= " AND r.item_name = ?";
        $reqParams[] = $item_filter;
    }

    $reqSql .= " ORDER BY r.item_name, r.size, c.name";
    $st = $pdo->prepare($reqSql);
    $st->execute($reqParams);
    $reqRows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    foreach ($reqRows as $r) {
        $cadetId = (int)($r['cadet_id'] ?? 0);
        $itemName = trim((string)($r['item_name'] ?? ''));
        $itemSize = trim((string)($r['item_size'] ?? ''));
        $qty = max(1, (int)($r['qty'] ?? 1));

        if ($cadetId <= 0 || $itemName === '') continue;
        if (ord_cadet_has_issue($pdo, $cadetId, $itemName, $itemSize)) continue;

        $entryKey = $cadetId . '|' . ord_normalise_key($itemName, $itemSize);

        if (isset($neededMap[$entryKey])) {
            if ($qty > (int)$neededMap[$entryKey]['qty']) $neededMap[$entryKey]['qty'] = $qty;
        } else {
            $neededMap[$entryKey] = [
                'cadet_id' => $cadetId,
                'name' => (string)($r['name'] ?? ''),
                'rank' => (string)($r['rank'] ?? ''),
                'cadet_number' => (string)($r['cadet_number'] ?? ''),
                'item_name' => $itemName,
                'item_size' => $itemSize,
                'qty' => $qty,
            ];
        }
    }
}

/* Group report */
$trackingMap = ord_get_tracking_map($pdo);
$grouped = [];

foreach ($neededMap as $row) {
    $groupKey = ord_normalise_key($row['item_name'], $row['item_size']);

    if (!isset($grouped[$groupKey])) {
        $stockRow = ord_find_stock($pdo, $row['item_name'], $row['item_size']);
        $tracking = $trackingMap[$groupKey] ?? [
            'status' => 'open',
            'notes' => '',
            'ordered_at' => null,
            'received_at' => null,
        ];

        $grouped[$groupKey] = [
            'item' => $row['item_name'],
            'size' => $row['item_size'],
            'stock' => $stockRow ? (int)$stockRow['stock_qty'] : 0,
            'needed' => 0,
            'cadets' => [],
            'status' => $tracking['status'] ?? 'open',
            'notes' => $tracking['notes'] ?? '',
            'ordered_at' => $tracking['ordered_at'] ?? null,
            'received_at' => $tracking['received_at'] ?? null,
        ];
    }

    $grouped[$groupKey]['needed'] += (int)$row['qty'];
    $grouped[$groupKey]['cadets'][] = $row;
}

foreach ($grouped as $key => $g) {
    $toOrder = max(0, (int)$g['needed'] - (int)$g['stock']);
    if ($only_to_order && $toOrder <= 0) {
        unset($grouped[$key]);
        continue;
    }
    if ($status_filter !== 'all' && ($g['status'] ?? 'open') !== $status_filter) {
        unset($grouped[$key]);
    }
}

uasort($grouped, function ($a, $b) {
    return [($a['item'] ?? ''), ($a['size'] ?? '')] <=> [($b['item'] ?? ''), ($b['size'] ?? '')];
});

$totalLines = count($grouped);
$totalNeeded = 0;
$totalStock = 0;
$totalToOrder = 0;
$orderedCount = 0;
$receivedCount = 0;

foreach ($grouped as $g) {
    $totalNeeded += (int)$g['needed'];
    $totalStock += (int)$g['stock'];
    $totalToOrder += max(0, (int)$g['needed'] - (int)$g['stock']);
    if (($g['status'] ?? 'open') === 'ordered') $orderedCount++;
    if (($g['status'] ?? 'open') === 'received') $receivedCount++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Uniform Ordering Report</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body{font-family:Arial,sans-serif;font-size:13px;color:#000;margin:20px;background:#fff}
h1{margin:0;font-size:28px} h2{margin:22px 0 5px 0;font-size:17px}
.topbar{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;margin-bottom:18px;flex-wrap:wrap}
.meta{font-size:12px;color:#666;margin-bottom:10px}
.filters-wrap{background:#fafafa;border:1px solid #ddd;padding:12px;margin-bottom:18px}
.filters{display:flex;flex-wrap:wrap;gap:10px 14px;align-items:end}
.filter-group{display:flex;flex-direction:column;gap:4px;min-width:180px}
label{font-weight:600;font-size:12px}
select,button,input[type="text"]{padding:6px 10px;font-size:13px}
.checkbox-line{display:flex;align-items:center;gap:8px;min-height:32px}
.checkbox-line label{font-weight:400;font-size:13px}
.stats{display:flex;flex-wrap:wrap;gap:12px;margin-bottom:18px}
.stat-box{border:1px solid #ddd;background:#f8f8f8;padding:12px 14px;min-width:135px}
.stat-label{font-size:11px;color:#666;text-transform:uppercase;margin-bottom:6px}
.stat-value{font-size:24px;font-weight:700}
.two-col{display:grid;grid-template-columns:2fr 1fr;gap:18px}
.panel{border:1px solid #ddd;background:#fff;padding:14px}
.note{color:#666;font-size:12px;margin-bottom:12px}
.empty{padding:20px;background:#f8f8f8;border:1px solid #ddd;margin-bottom:20px}
.item-block{margin-bottom:22px;padding-bottom:8px;border-bottom:1px solid #eee}
.badge-row{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:8px}
.badge{display:inline-block;border:1px solid #ccc;background:#f4f4f4;padding:4px 8px;font-size:12px}
.badge-open{background:#f4f4f4}
.badge-ordered{background:#fff3cd;border-color:#e2c66d}
.badge-received{background:#d1e7dd;border-color:#88b89a}
.action-row{display:flex;flex-wrap:wrap;gap:8px;margin:10px 0}
.action-row form{display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin:0}
.status-note{font-size:12px;color:#666;margin-bottom:8px}
.notes-box{margin-top:6px;font-size:12px;color:#555}
table{width:100%;border-collapse:collapse;margin-bottom:18px}
th,td{padding:8px 10px;border-bottom:1px solid #ddd;vertical-align:top;text-align:left}
th{background:#f4f4f4}
.print-only{display:none}
@media (max-width: 900px){.two-col{grid-template-columns:1fr}}
@media print{
    body{margin:5px;font-size:11px;background:#fff!important;color:#000!important}
    .no-print{display:none!important}
    .print-only{display:block!important}
    .print-header{margin-bottom:10px}
    .print-header h1{margin:0 0 4px 0;font-size:18px}
    .print-meta{font-size:11px;color:#333;margin-bottom:8px}
    .print-table{width:100%;border-collapse:collapse}
    .print-table th,.print-table td{border:1px solid #000;padding:5px;font-size:11px;background:#fff!important;color:#000!important}
    .print-table th{background:#eee!important}
}
</style>
</head>
<body>

<div class="topbar no-print">
    <div style="width:100%; margin-bottom:10px;">
        <button onclick="window.location.href='https://430uniforms.com/AAFC_Uniform_System_v6/public/dashboard.php'">
            ← Back to Dashboard
        </button>
    </div>
        <h1>Uniform Ordering Report</h1>
        <div class="meta">
            <?= $cadet_filter !== 'all' ? 'Showing one cadet' : 'Showing all cadets' ?>
            <?= $year !== 'all' ? ' | Intake Year: ' . ord_h($year) : ' | All intake years' ?>
            <?= $item_filter !== 'all' ? ' | Item: ' . ord_h($item_filter) : '' ?>
            <?= $only_to_order ? ' | Only items needing order' : '' ?>
            <?= $status_filter !== 'all' ? ' | Status: ' . ord_h(ucfirst($status_filter)) : '' ?>
        </div>
    </div>
    <div><button type="button" onclick="window.print()">Print / Save as PDF</button></div>
</div>

<div class="filters-wrap no-print">
    <form method="get" class="filters">
        <div class="filter-group">
            <label for="year">Filter by Intake Year</label>
            <select name="year" id="year" onchange="this.form.submit()">
                <option value="all">All Intakes</option>
                <?php foreach ($yearOptions as $y): ?>
                    <option value="<?= ord_h($y) ?>" <?= ((string)$y === (string)$year ? 'selected' : '') ?>><?= ord_h($y) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
            <label for="cadet">Filter by Cadet</label>
            <select name="cadet" id="cadet" onchange="this.form.submit()">
                <option value="all">All Cadets</option>
                <?php foreach ($cadetOptions as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= ((string)$cadet_filter === (string)$c['id'] ? 'selected' : '') ?>><?= ord_h($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
            <label for="item">Filter by Item</label>
            <select name="item" id="item" onchange="this.form.submit()">
                <option value="all">All Items</option>
                <?php foreach ($itemOptions as $item): ?>
                    <option value="<?= ord_h($item) ?>" <?= ((string)$item_filter === (string)$item ? 'selected' : '') ?>><?= ord_h($item) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
            <label for="status">Smart Order Status</label>
            <select name="status" id="status" onchange="this.form.submit()">
                <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>All</option>
                <option value="open" <?= $status_filter === 'open' ? 'selected' : '' ?>>Open</option>
                <option value="ordered" <?= $status_filter === 'ordered' ? 'selected' : '' ?>>Ordered</option>
                <option value="received" <?= $status_filter === 'received' ? 'selected' : '' ?>>Received</option>
            </select>
        </div>

        <div class="filter-group">
            <label>Options</label>
            <div class="checkbox-line">
                <input type="checkbox" id="only_to_order" name="only_to_order" value="1" <?= $only_to_order ? 'checked' : '' ?> onchange="this.form.submit()">
                <label for="only_to_order">Only show items needing order</label>
            </div>
        </div>
    </form>
</div>

<div class="stats no-print">
    <div class="stat-box"><div class="stat-label">Item Lines</div><div class="stat-value"><?= (int)$totalLines ?></div></div>
    <div class="stat-box"><div class="stat-label">To Order</div><div class="stat-value"><?= (int)$totalToOrder ?></div></div>
    <div class="stat-box"><div class="stat-label">Ordered</div><div class="stat-value"><?= (int)$orderedCount ?></div></div>
    <div class="stat-box"><div class="stat-label">Received</div><div class="stat-value"><?= (int)$receivedCount ?></div></div>
</div>

<div class="two-col no-print">
    <div class="panel">
        <h2>Missing / To Order</h2>
        <div class="note">Smart ordering is now saved in the system. Each item line can be marked as Open, Ordered or Received, and that status will stay saved for the item and size combination.</div>

        <?php if (empty($grouped)): ?>
            <div class="empty">No uniforms are currently required for ordering.</div>
        <?php else: ?>
            <?php foreach ($grouped as $g): ?>
                <?php
                $needed = (int)$g['needed'];
                $stock = (int)$g['stock'];
                $toOrder = max(0, $needed - $stock);
                $status = $g['status'] ?? 'open';
                $notes = $g['notes'] ?? '';
                ?>
                <div class="item-block">
                    <h2><?= ord_h($g['item']) ?><?= $g['size'] !== '' ? ' — Size ' . ord_h($g['size']) : '' ?></h2>
                    <div class="badge-row">
                        <span class="badge">Needed: <?= $needed ?></span>
                        <span class="badge">Stock: <?= $stock ?></span>
                        <span class="badge">To Order: <?= $toOrder ?></span>
                        <span class="badge <?= $status === 'ordered' ? 'badge-ordered' : ($status === 'received' ? 'badge-received' : 'badge-open') ?>">
                            Status: <?= ord_h(ucfirst($status)) ?>
                        </span>
                    </div>

                    <div class="status-note">
                        <?php if ($status === 'ordered' && !empty($g['ordered_at'])): ?>
                            Ordered on <?= ord_h($g['ordered_at']) ?>
                        <?php elseif ($status === 'received' && !empty($g['received_at'])): ?>
                            Received on <?= ord_h($g['received_at']) ?>
                        <?php else: ?>
                            Not yet marked as ordered.
                        <?php endif; ?>
                    </div>

                    <div class="action-row">
                        <form method="post">
                            <input type="hidden" name="item_name" value="<?= ord_h($g['item']) ?>">
                            <input type="hidden" name="item_size" value="<?= ord_h($g['size']) ?>">
                            <input type="hidden" name="track_action" value="open">
                            <input type="hidden" name="notes" value="<?= ord_h($notes) ?>">
                            <button type="submit">Mark Open</button>
                        </form>

                        <form method="post">
                            <input type="hidden" name="item_name" value="<?= ord_h($g['item']) ?>">
                            <input type="hidden" name="item_size" value="<?= ord_h($g['size']) ?>">
                            <input type="hidden" name="track_action" value="ordered">
                            <input type="hidden" name="notes" value="<?= ord_h($notes) ?>">
                            <button type="submit">Mark Ordered</button>
                        </form>

                        <form method="post">
                            <input type="hidden" name="item_name" value="<?= ord_h($g['item']) ?>">
                            <input type="hidden" name="item_size" value="<?= ord_h($g['size']) ?>">
                            <input type="hidden" name="track_action" value="received">
                            <input type="hidden" name="notes" value="<?= ord_h($notes) ?>">
                            <button type="submit">Mark Received</button>
                        </form>
                    </div>

                    <form method="post" class="action-row" style="margin-top:0;">
                        <input type="hidden" name="item_name" value="<?= ord_h($g['item']) ?>">
                        <input type="hidden" name="item_size" value="<?= ord_h($g['size']) ?>">
                        <input type="hidden" name="track_action" value="<?= ord_h($status) ?>">
                        <label for="notes_<?= md5($g['item'] . '|' . $g['size']) ?>">Notes</label>
                        <input type="text" id="notes_<?= md5($g['item'] . '|' . $g['size']) ?>" name="notes" value="<?= ord_h($notes) ?>" placeholder="Supplier, PO, follow-up, etc." style="min-width:240px;">
                        <button type="submit">Save Notes</button>
                    </form>

                    <?php if ($notes !== ''): ?>
                        <div class="notes-box"><strong>Saved notes:</strong> <?= ord_h($notes) ?></div>
                    <?php endif; ?>

                    <table>
                        <tr>
                            <th>Cadet</th>
                            <th>Rank</th>
                            <th>Cadet ID</th>
                            <th>Qty</th>
                        </tr>
                        <?php foreach ($g['cadets'] as $c): ?>
                            <tr>
                                <td><?= ord_h($c['name']) ?></td>
                                <td><?= ord_h($c['rank']) ?></td>
                                <td><?= ord_h($c['cadet_number']) ?></td>
                                <td><?= (int)$c['qty'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="panel">
        <h2>Quick Order Summary</h2>
        <div class="note">Use this to track what is still open, what has already been ordered, and what has been received.</div>

        <?php if (empty($grouped)): ?>
            <div class="empty">Nothing to summarise.</div>
        <?php else: ?>
            <table>
                <tr>
                    <th>Item</th>
                    <th>Size</th>
                    <th>To Order</th>
                    <th>Status</th>
                </tr>
                <?php foreach ($grouped as $g): ?>
                    <tr>
                        <td><?= ord_h($g['item']) ?></td>
                        <td><?= ord_h($g['size']) ?></td>
                        <td><?= max(0, (int)$g['needed'] - (int)$g['stock']) ?></td>
                        <td><?= ord_h(ucfirst($g['status'] ?? 'open')) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>

<div class="print-only">
    <div class="print-header">
        <h1>Uniform Ordering Report</h1>
        <div class="print-meta">
            <?= $cadet_filter !== 'all' ? 'Showing one cadet' : 'Showing all cadets' ?>
            <?= $year !== 'all' ? ' | Intake Year: ' . ord_h($year) : ' | All intake years' ?>
            <?= $item_filter !== 'all' ? ' | Item: ' . ord_h($item_filter) : '' ?>
            <?= $status_filter !== 'all' ? ' | Status: ' . ord_h(ucfirst($status_filter)) : '' ?>
        </div>
    </div>

    <?php if (empty($grouped)): ?>
        <div>No uniforms are currently required for ordering.</div>
    <?php else: ?>
        <table class="print-table">
            <tr>
                <th>Item</th>
                <th>Size</th>
                <th>Needed</th>
                <th>Stock</th>
                <th>To Order</th>
                <th>Status</th>
                <th>Notes</th>
            </tr>
            <?php foreach ($grouped as $g): ?>
                <?php
                $needed = (int)$g['needed'];
                $stock = (int)$g['stock'];
                $toOrder = max(0, $needed - $stock);
                ?>
                <tr>
                    <td><?= ord_h($g['item']) ?></td>
                    <td><?= ord_h($g['size']) ?></td>
                    <td><?= $needed ?></td>
                    <td><?= $stock ?></td>
                    <td><?= $toOrder ?></td>
                    <td><?= ord_h(ucfirst($g['status'] ?? 'open')) ?></td>
                    <td><?= ord_h($g['notes'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

</body>
</html>
