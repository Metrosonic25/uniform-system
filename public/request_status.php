<?php
require_once __DIR__ . '/../includes/db.php';

function h($s) {
  return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

$token = $_GET['t'] ?? '';
if (!$token) {
  http_response_code(400);
  die('Missing tracking token.');
}

$stmt = $pdo->prepare("
  SELECT 
    r.id,
    r.item_name,
    r.size,
    r.qty,
    r.status,
    r.created_at,
    r.updated_at,
    r.notes,
    c.name AS cadet_name,
    c.rank AS cadet_rank,
    c.cadet_id AS cadet_number
  FROM requests r
  LEFT JOIN cadets c ON c.id = r.cadet_id
  WHERE r.tracking_token = ?
  LIMIT 1
");
$stmt->execute([$token]);
$r = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$r) {
  http_response_code(404);
  die('Invalid or expired tracking link.');
}

$status = strtolower($r['status'] ?? 'pending');
$badgeClass = match ($status) {
  'approved' => 'success',
  'rejected' => 'danger',
  default    => 'warning'
};
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Request Status</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
  body {
    background:#f5f8fc;
    font-family: "Segoe UI", system-ui, -apple-system, sans-serif;
  }
  .card {
    border-radius: 14px;
  }
  .badge {
    font-size: 0.95rem;
    padding: 0.45em 0.8em;
  }
  .air-blue {
    color:#002a5c;
  }
</style>
</head>
<body>

<div class="container py-4" style="max-width: 850px;">
  <div class="card shadow-sm p-4">
    <h3 class="air-blue mb-1">Uniform Request Status</h3>
    <div class="text-muted mb-3">Tracking reference</div>

    <div class="row g-3">
      <div class="col-md-6">
        <div class="fw-semibold">Cadet</div>
        <div><?= h(trim(($r['cadet_rank'] ?? '') . ' ' . ($r['cadet_name'] ?? ''))) ?></div>
        <?php if (!empty($r['cadet_number'])): ?>
          <div class="text-muted small"><?= h($r['cadet_number']) ?></div>
        <?php endif; ?>
      </div>

      <div class="col-md-6">
        <div class="fw-semibold">Current Status</div>
        <span class="badge bg-<?= $badgeClass ?>">
          <?= ucfirst(h($status)) ?>
        </span>
        <div class="text-muted small mt-2">
          Submitted: <?= h($r['created_at']) ?><br>
          Last update: <?= h($r['updated_at'] ?? $r['created_at']) ?>
        </div>
      </div>

      <div class="col-12"><hr></div>

      <div class="col-12">
        <div class="fw-semibold">Requested Item</div>
        <div><?= h($r['item_name']) ?></div>
        <div class="text-muted">
          Size: <?= h($r['size']) ?> |
          Quantity: <?= (int)$r['qty'] ?>
        </div>

        <?php if (!empty($r['notes'])): ?>
          <div class="mt-2">
            <span class="fw-semibold">Notes:</span>
            <?= h($r['notes']) ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="col-12"><hr></div>

      <div class="col-12 text-muted small">
        If you have questions about this request, please contact squadron staff
        and quote the tracking link you were given.
      </div>
    </div>
  </div>
</div>

</body>
</html>
