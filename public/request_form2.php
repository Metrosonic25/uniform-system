<?php
// public/request_form.php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config.php';

$msg = $err = "";

// Small safety helpers if your functions.php doesn't have them
if (!function_exists('sanitize')) {
  function sanitize($v) { return trim((string)$v); }
}
if (!function_exists('h')) {
  function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}

// Fetch cadets for dropdown (public form needs a way to pick cadet)
$cadets = $pdo->query("SELECT id, name, cadet_id FROM cadets ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Fetch stock items (used to build item->sizes dropdown mapping)
$items = $pdo->query("SELECT id, name, size FROM items ORDER BY name, size")->fetchAll(PDO::FETCH_ASSOC);

// Build name => [ {id, size}, ... ]
$itemMap = [];
foreach ($items as $it) {
  $nm = (string)$it['name'];
  if (!isset($itemMap[$nm])) $itemMap[$nm] = [];
  $itemMap[$nm][] = [
    'id'   => (int)$it['id'],
    'size' => (string)($it['size'] ?? '')
  ];
}
$itemNames = array_keys($itemMap);
sort($itemNames);

// Handle submit (multiple rows)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $cadet_id = (int)($_POST['cadet_id'] ?? 0);
  $requester = sanitize($_POST['requester_name'] ?? '');
  $email = sanitize($_POST['requester_email'] ?? '');
  $global_notes = sanitize($_POST['global_notes'] ?? '');

  // Arrays (one per row)
  $item_name_arr = $_POST['item_name'] ?? [];
  $size_arr      = $_POST['size_label'] ?? [];
  $qty_arr       = $_POST['qty'] ?? [];
  $notes_arr     = $_POST['notes'] ?? [];

  if ($cadet_id <= 0) {
    $err = "Please select a cadet.";
  } elseif (!is_array($item_name_arr) || count($item_name_arr) === 0) {
    $err = "Please add at least one item.";
  } else {
    // Validate + insert each row that has a selected item
    $inserted = 0;

    $pdo->beginTransaction();
    try {
      $ins = $pdo->prepare("
        INSERT INTO requests
          (cadet_id, item_name, size, qty, status, created_at, notes, requester_email)
        VALUES
          (?, ?, ?, ?, 'pending', NOW(), ?, ?)
      ");

      for ($i = 0; $i < count($item_name_arr); $i++) {
        $itemName = sanitize($item_name_arr[$i] ?? '');
        $sizeLbl  = sanitize($size_arr[$i] ?? '');
        $qty      = (int)($qty_arr[$i] ?? 1);
        $rowNotes = sanitize($notes_arr[$i] ?? '');

        if ($itemName === '') continue; // skip empty row
        if ($qty < 1) $qty = 1;

        // Combine per-row notes + global notes (optional)
        $finalNotes = trim($rowNotes);
        if ($global_notes !== '') {
          $finalNotes = ($finalNotes !== '' ? ($finalNotes . " | ") : "") . $global_notes;
        }
        if ($requester !== '') {
          $finalNotes = ($finalNotes !== '' ? ($finalNotes . " | ") : "") . "Submitted by: " . $requester;
        }

        // IMPORTANT:
        // size_map requires size_label NOT NULL in your setup, but requests.size can be NULL.
        // We keep requests.size as NULL if empty, otherwise store the chosen label.
        $dbSize = ($sizeLbl !== '' ? $sizeLbl : null);

        $ins->execute([
          $cadet_id,
          $itemName,
          $dbSize,
          $qty,
          ($finalNotes !== '' ? $finalNotes : null),
          ($email !== '' ? $email : null)
        ]);

        $inserted++;
      }

      if ($inserted === 0) {
        $pdo->rollBack();
        $err = "Nothing submitted (all rows were empty).";
      } else {
        $pdo->commit();
        $msg = "Submitted {$inserted} item(s) for approval.";
      }
    } catch (Exception $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      $err = "Error submitting request: " . $e->getMessage();
    }
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Uniform Request Form</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- If your site uses Bootstrap already, keep this.
       If not, you can remove and rely on your own CSS. -->
  <link rel="stylesheet" href="<?= h(BASE_URL) ?>/assets/bootstrap.min.css">
  <link rel="stylesheet" href="<?= h(BASE_URL) ?>/assets/bootstrap-icons.css">
  <link rel="stylesheet" href="<?= h(BASE_URL) ?>/assets/style.css">

  <style>
    .card { border-radius: 14px; }
    .item-row { border: 1px solid rgba(0,0,0,.08); border-radius: 12px; padding: 12px; }
    .item-row + .item-row { margin-top: 10px; }
    .btn-icon { display:inline-flex; align-items:center; gap:.4rem; }
  </style>
</head>
<body class="bg-light">

<div class="container py-4" style="max-width: 980px;">
  <div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="h3 m-0">Uniform Request</h1>
    <a class="btn btn-outline-secondary btn-sm" href="https://430uniforms.com/AAFC_Uniform_System_v6/public/cadet_portal.php">Back</a>
  </div>

  <?php if ($msg): ?>
    <div class="alert alert-success"><?= h($msg) ?></div>
  <?php endif; ?>
  <?php if ($err): ?>
    <div class="alert alert-danger"><?= h($err) ?></div>
  <?php endif; ?>

  <div class="card shadow-sm">
    <div class="card-body">
      <p class="text-muted mb-4">Add one or more uniform items. All submissions are <b>pending</b> until staff approve them.</p>

      <form method="post" id="requestForm">
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Cadet</label>
            <select name="cadet_id" class="form-select" required>
              <option value="">Select…</option>
              <?php foreach ($cadets as $c): ?>
                <option value="<?= (int)$c['id'] ?>">
                  <?= h($c['name']) ?><?= !empty($c['cadet_id']) ? " — " . h($c['cadet_id']) : "" ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-3">
            <label class="form-label">Submitted By (optional)</label>
            <input class="form-control" name="requester_name" placeholder="e.g. FS Smith">
          </div>

          <div class="col-md-3">
            <label class="form-label">Email (optional)</label>
            <input class="form-control" name="requester_email" placeholder="name@example.com">
          </div>
        </div>

        <div class="d-flex align-items-center justify-content-between mb-2">
          <h2 class="h5 m-0">Items</h2>
          <button type="button" class="btn btn-primary btn-sm btn-icon" id="addRowBtn">
            <i class="bi bi-plus-circle"></i> Add item
          </button>
        </div>

        <div id="rowsWrap">
          <!-- one default row -->
        </div>

        <div class="mt-3">
          <label class="form-label">General Notes (optional)</label>
          <textarea class="form-control" name="global_notes" rows="2" placeholder="Any extra info for staff…"></textarea>
        </div>

        <div class="d-flex gap-2 mt-4">
          <button class="btn btn-success btn-icon" type="submit">
            <i class="bi bi-send"></i> Submit for Approval
          </button>
          <button class="btn btn-outline-secondary" type="reset" onclick="resetRows()">Clear</button>
        </div>
      </form>
    </div>
  </div>

  <div class="text-center text-muted small mt-3">
    © <?= date('Y') ?> — AAFC Uniform System
  </div>
</div>

<script>
  // itemName => [{id, size}]
  const ITEM_MAP = <?= json_encode($itemMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

  const rowsWrap = document.getElementById('rowsWrap');
  const addRowBtn = document.getElementById('addRowBtn');

  function makeRow() {
    const div = document.createElement('div');
    div.className = 'item-row';

    div.innerHTML = `
      <div class="row g-3 align-items-end">
        <div class="col-md-5">
          <label class="form-label">Item</label>
          <select class="form-select item-name" name="item_name[]">
            <option value="">Select…</option>
            ${Object.keys(ITEM_MAP).map(n => `<option value="${escapeHtml(n)}">${escapeHtml(n)}</option>`).join('')}
          </select>
          <div class="form-text">Pick the item name as it appears in Stock.</div>
        </div>

        <div class="col-md-3">
          <label class="form-label">Size (from stock)</label>
          <select class="form-select size-label" name="size_label[]">
            <option value="">Select item first…</option>
          </select>
        </div>

        <div class="col-md-2">
          <label class="form-label">Qty</label>
          <input class="form-control" type="number" name="qty[]" min="1" value="1">
        </div>

        <div class="col-md-2 d-flex justify-content-end">
          <button type="button" class="btn btn-outline-danger btn-sm btn-icon remove-row">
            <i class="bi bi-trash"></i> Remove
          </button>
        </div>

        <div class="col-12">
          <label class="form-label">Notes (optional)</label>
          <input class="form-control" name="notes[]" placeholder="e.g. missing item / replacement / already has item">
        </div>
      </div>
    `;

    // wire events
    const itemSel = div.querySelector('.item-name');
    const sizeSel = div.querySelector('.size-label');
    const removeBtn = div.querySelector('.remove-row');

    itemSel.addEventListener('change', () => {
      const name = itemSel.value;
      sizeSel.innerHTML = '';

      if (!name || !ITEM_MAP[name]) {
        sizeSel.innerHTML = `<option value="">Select item first…</option>`;
        return;
      }

      // build size options from stock sizes for that item name
      const sizes = ITEM_MAP[name].map(x => x.size).filter(s => (s ?? '') !== '');
      if (sizes.length === 0) {
        sizeSel.innerHTML = `<option value="">(No sizes in stock list)</option>`;
      } else {
        sizeSel.innerHTML = `<option value="">Select…</option>` + sizes.map(s => `<option value="${escapeHtml(s)}">${escapeHtml(s)}</option>`).join('');
      }
    });

    removeBtn.addEventListener('click', () => {
      div.remove();
      if (rowsWrap.children.length === 0) addRow(); // keep at least 1 row
    });

    return div;
  }

  function addRow() {
    rowsWrap.appendChild(makeRow());
  }

  function resetRows() {
    rowsWrap.innerHTML = '';
    addRow();
  }

  addRowBtn.addEventListener('click', addRow);

  function escapeHtml(str) {
    return String(str)
      .replaceAll('&', '&amp;')
      .replaceAll('<', '&lt;')
      .replaceAll('>', '&gt;')
      .replaceAll('"', '&quot;')
      .replaceAll("'", '&#039;');
  }

  // init with one row
  resetRows();
</script>

</body>
</html>