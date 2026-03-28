<?php
// public/uniform_audit_public.php
// Fixed for v6.5: audit form writes ONLY to the audits table.

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/site_settings.php';

$msg = '';
$err = '';

function audit_table_exists(PDO $pdo, string $table): bool {
  try {
    $st = $pdo->prepare("SHOW TABLES LIKE ?");
    $st->execute([$table]);
    return (bool)$st->fetchColumn();
  } catch (Exception $e) {
    return false;
  }
}

function audit_col_exists(PDO $pdo, string $table, string $col): bool {
  try {
    $st = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
    $st->execute([$col]);
    return (bool)$st->fetch(PDO::FETCH_ASSOC);
  } catch (Exception $e) {
    return false;
  }
}

$cadets = $pdo->query("SELECT id, name FROM cadets ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$items  = $pdo->query("SELECT DISTINCT name FROM items ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

if (!audit_table_exists($pdo, 'audits')) {
  $err = "The audits table does not exist yet. Please run audits_table.sql first.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $err === '') {
  $cadet_id     = (int)($_POST['cadet_id'] ?? 0);
  $submitted_by = trim((string)($_POST['submitted_by'] ?? ''));
  $item_name    = trim((string)($_POST['item_name'] ?? ''));
  $size         = trim((string)($_POST['size'] ?? ''));
  $qty          = max(1, (int)($_POST['qty'] ?? 1));
  $notes        = trim((string)($_POST['notes'] ?? ''));

  if ($cadet_id <= 0 || $item_name === '') {
    $err = "Please select a cadet and an item.";
  } else {
    try {
      $hasSubmittedBy = audit_col_exists($pdo, 'audits', 'submitted_by');
      $hasCreatedAt   = audit_col_exists($pdo, 'audits', 'created_at');

      $finalNotes = $notes;
      if (!$hasSubmittedBy && $submitted_by !== '') {
        $finalNotes = ($finalNotes !== '' ? $finalNotes . " | " : "") . "Submitted by: " . $submitted_by;
      }

      if ($hasSubmittedBy && $hasCreatedAt) {
        $stmt = $pdo->prepare("
          INSERT INTO audits (cadet_id, item_name, size, qty, notes, status, submitted_by, created_at)
          VALUES (?, ?, ?, ?, ?, 'pending', ?, NOW())
        ");
        $stmt->execute([
          $cadet_id,
          $item_name,
          ($size !== '' ? $size : null),
          $qty,
          ($finalNotes !== '' ? $finalNotes : null),
          ($submitted_by !== '' ? $submitted_by : null),
        ]);
      } elseif ($hasSubmittedBy) {
        $stmt = $pdo->prepare("
          INSERT INTO audits (cadet_id, item_name, size, qty, notes, status, submitted_by)
          VALUES (?, ?, ?, ?, ?, 'pending', ?)
        ");
        $stmt->execute([
          $cadet_id,
          $item_name,
          ($size !== '' ? $size : null),
          $qty,
          ($finalNotes !== '' ? $finalNotes : null),
          ($submitted_by !== '' ? $submitted_by : null),
        ]);
      } elseif ($hasCreatedAt) {
        $stmt = $pdo->prepare("
          INSERT INTO audits (cadet_id, item_name, size, qty, notes, status, created_at)
          VALUES (?, ?, ?, ?, ?, 'pending', NOW())
        ");
        $stmt->execute([
          $cadet_id,
          $item_name,
          ($size !== '' ? $size : null),
          $qty,
          ($finalNotes !== '' ? $finalNotes : null),
        ]);
      } else {
        $stmt = $pdo->prepare("
          INSERT INTO audits (cadet_id, item_name, size, qty, notes, status)
          VALUES (?, ?, ?, ?, ?, 'pending')
        ");
        $stmt->execute([
          $cadet_id,
          $item_name,
          ($size !== '' ? $size : null),
          $qty,
          ($finalNotes !== '' ? $finalNotes : null),
        ]);
      }

      $msg = "Audit submitted. It is pending until staff approve it.";
    } catch (Exception $e) {
      $err = "Database error: " . $e->getMessage();
    }
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($SITE_NAME ?? 'AAFC Uniform System') ?> — Uniform Audit</title>
  <link rel="stylesheet" href="<?= htmlspecialchars(BASE_URL) ?>/assets/style.css">
  <style>
    body { background:#f3f6fb; }
    .public-wrap { max-width: 900px; margin: 40px auto; padding: 0 16px; }
    .public-card { background:#fff; border:1px solid #e5ebf5; border-radius:14px; padding:20px; box-shadow: 0 8px 24px rgba(16,24,40,.06); }
    .public-head { display:flex; align-items:center; gap:12px; margin-bottom:10px; }
    .public-head img { width:34px; height:34px; border-radius:8px; }
    .muted { color:#6b7280; }
    .row2 { display:grid; grid-template-columns: 1fr 1fr; gap:14px; }
    .row1 { display:grid; grid-template-columns: 1fr; gap:14px; }
    @media (max-width: 720px){ .row2{ grid-template-columns:1fr; } }
    .alert-ok { background:#ecfdf3; border:1px solid #a7f3d0; padding:10px 12px; border-radius:10px; margin:12px 0; }
    .alert-bad{ background:#fef2f2; border:1px solid #fecaca; padding:10px 12px; border-radius:10px; margin:12px 0; }
    .actions { display:flex; gap:10px; flex-wrap:wrap; margin-top:10px; }
    .btn-link { background:#fff; color:#002a5c; border:1px solid #c7d2e5; padding:10px 14px; border-radius:10px; text-decoration:none; }
  </style>
</head>
<body>
  <div class="public-wrap">
    <div class="public-card">
      <div class="public-head">
        <img src="<?= htmlspecialchars($SITE_LOGO ?? '') ?>" alt="">
        <div>
          <h2 style="margin:0">Uniform Audit Form</h2>
          <div class="muted">Submitted audits are <b>pending</b> until staff approve them.</div>
        </div>
      </div>

      <?php if ($msg): ?><div class="alert-ok"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
      <?php if ($err): ?><div class="alert-bad"><?= htmlspecialchars($err) ?></div><?php endif; ?>

      <form method="post" class="row1">
        <div>
          <label>Cadet</label>
          <select name="cadet_id" required>
            <option value="">Select...</option>
            <?php foreach ($cadets as $c): ?>
              <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label>Submitted By (optional)</label>
          <input name="submitted_by" placeholder="e.g. FS Smith">
        </div>

        <div>
          <label>Item</label>
          <select name="item_name" required>
            <option value="">Select...</option>
            <?php foreach ($items as $i): ?>
              <option value="<?= htmlspecialchars($i['name']) ?>"><?= htmlspecialchars($i['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <div class="muted" style="margin-top:6px;">Tip: pick the item name exactly as it appears in Stock.</div>
        </div>

        <div class="row2">
          <div>
            <label>Size (optional)</label>
            <input name="size" placeholder="e.g. 75R / 37S / 56">
          </div>
          <div>
            <label>Qty</label>
            <input type="number" name="qty" min="1" value="1">
          </div>
        </div>

        <div>
          <label>Notes (optional)</label>
          <textarea name="notes" rows="4" placeholder="Optional notes (e.g. already has item but not recorded)"></textarea>
        </div>

        <div class="actions">
          <button class="btn" type="submit">Submit Audit</button>
          <a class="btn-link" href="<?= htmlspecialchars(BASE_URL) ?>/cadet_portal.php">Back to Cadet Portal</a>
        </div>
      </form>
    </div>
  </div>
</body>
</html>
