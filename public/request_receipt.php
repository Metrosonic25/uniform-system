<?php
require_once __DIR__ . '/../includes/db.php';

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$token = $_GET['t'] ?? '';
if (!$token) { http_response_code(400); die('Missing tracking token.'); }

/*
  Your schema:
  - requests: id, cadet_id, item_name, size, qty, status, created_at, updated_at, attachment_path, notes, requester_email, tracking_token
  - cadets:   id, name, rank, cadet_id, ...
*/
$stmt = $pdo->prepare("
  SELECT r.*,
         c.cadet_id AS cadet_number,
         c.name     AS cadet_name,
         c.rank     AS cadet_rank
  FROM requests r
  LEFT JOIN cadets c ON c.id = r.cadet_id
  WHERE r.tracking_token = ?
  LIMIT 1
");
$stmt->execute([$token]);
$r = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$r) { http_response_code(404); die('Invalid tracking link.'); }

$statusLink = 'request_status.php?t=' . urlencode($token);

// Handle both possible qty column names (your DB uses qty)
$item = $r['item_name'] ?? ($r['item'] ?? '');
$qty  = (int)($r['qty'] ?? ($r['quantity'] ?? 1));

// Cadet display
$cadetLine = trim(($r['cadet_rank'] ?? '') . ' ' . ($r['cadet_name'] ?? ''));
$cadetNum  = $r['cadet_number'] ?? '';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Uniform Request Receipt</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background:#f5f8fc; font-family: "Segoe UI", system-ui, -apple-system, sans-serif; }
    .card { border-radius: 14px; }
    .btn-air { background:#002a5c; border:0; }
    .btn-air:hover { background:#003a80; }
    @media print {
      .no-print { display:none !important; }
      body { background:#fff; }
      .card { box-shadow:none !important; border:1px solid #ddd; }
    }
  </style>
</head>
<body>
<div class="container py-4" style="max-width: 900px;">
  <div class="card shadow-sm p-4">
    <h3 class="mb-1">Uniform Request Receipt</h3>
    <div class="text-muted mb-3">Save this page or bookmark the tracking link below.</div>

    <div class="row g-3">
      <div class="col-md-6">
        <div class="fw-semibold">Cadet</div>
        <div><?= h($cadetLine ?: 'Unknown cadet') ?></div>
        <?php if (!empty($cadetNum)): ?>
          <div class="text-muted small"><?= h($cadetNum) ?></div>
        <?php endif; ?>
      </div>

      <div class="col-md-6">
        <div class="fw-semibold">Status</div>
        <span class="badge bg-secondary"><?= h($r['status'] ?? 'pending') ?></span>
        <div class="text-muted small mt-1">
          Submitted: <?= h($r['created_at'] ?? '') ?><br>
          Last updated: <?= h($r['updated_at'] ?? $r['created_at'] ?? '') ?>
        </div>
      </div>

      <div class="col-12"><hr></div>

      <div class="col-12">
        <div class="fw-semibold">Requested Item</div>
        <div><?= h($item) ?></div>
        <div class="text-muted">
          Size: <?= h($r['size'] ?? '') ?> | Qty: <?= (int)$qty ?>
        </div>
        <?php if (!empty($r['notes'])): ?>
          <div class="mt-2"><span class="fw-semibold">Notes:</span> <?= h($r['notes']) ?></div>
        <?php endif; ?>
        <?php if (!empty($r['attachment_path'])): ?>
          <div class="mt-2">
            <span class="fw-semibold">Attachment:</span>
            <a href="../<?= h($r['attachment_path']) ?>" target="_blank" rel="noopener">View</a>
          </div>
        <?php endif; ?>
      </div>

      <div class="col-12"><hr></div>

      <div class="col-12">
        <div class="fw-semibold">Tracking Link</div>
        <input class="form-control" value="<?= h($statusLink) ?>" readonly onclick="this.select();">
        <div class="text-muted small mt-2">Tip: click the box to copy.</div>
      </div>
    </div>

    <div class="mt-3 d-flex gap-2 no-print">
      <a class="btn btn-air text-white" href="<?= h($statusLink) ?>">View Live Status</a>
      <button class="btn btn-outline-secondary" onclick="window.print()">Print / Save as PDF</button>
    </div>
  </div>
</div>
</body>
</html>
