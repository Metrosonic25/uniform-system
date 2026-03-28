<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/site_settings.php';


$cadets = $pdo->query("SELECT id, name FROM cadets ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$items  = $pdo->query("SELECT DISTINCT name FROM items ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

$error = '';

if (is_post()){
  $cadet_id        = (int)($_POST['cadet_id'] ?? 0);
  $item_name       = sanitize($_POST['item_name'] ?? '');
  $size            = sanitize($_POST['size'] ?? '');
  $qty             = max(1, (int)($_POST['qty'] ?? 1));
  $notes           = sanitize($_POST['notes'] ?? '');
  $requester_email = trim($_POST['requester_email'] ?? '');

  if (!$cadet_id || $item_name === '') {
    $error = "Please select a cadet and an item.";
  } elseif (!filter_var($requester_email, FILTER_VALIDATE_EMAIL)) {
    $error = "Please enter a valid email address.";
  } else {

    // optional attachment
    $attach_rel = null;
    if (!empty($_FILES['attachment']['name'])) {
      $uploads_dir = dirname(__DIR__) . '/uploads/requests';
      if (!is_dir($uploads_dir)) { @mkdir($uploads_dir, 0777, true); }

      $fn = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/','_', $_FILES['attachment']['name']);
      $target = $uploads_dir . '/' . $fn;

      if (is_uploaded_file($_FILES['attachment']['tmp_name']) && move_uploaded_file($_FILES['attachment']['tmp_name'], $target)) {
        $attach_rel = 'uploads/requests/' . $fn;
      }
    }

    $token = bin2hex(random_bytes(16));

    $stmt = $pdo->prepare("
      INSERT INTO requests
      (cadet_id, item_name, size, qty, notes, attachment_path, requester_email, tracking_token)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
      $cadet_id,
      $item_name,
      $size,
      $qty,
      ($notes !== '' ? $notes : null),
      $attach_rel,
      $requester_email,
      $token
    ]);

    // IMPORTANT: go to receipt so cadet sees token + tracking link
    header("Location: request_receipt.php?t=" . urlencode($token));
    exit;
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($SITE_NAME) ?> — Uniform Request Form</title>

  <!-- Keep your site styling -->
  <link rel="stylesheet" href="<?= h(BASE_URL) ?>/assets/style.css">

  <!-- Optional: Bootstrap for nicer form controls (safe to remove if you don't want it) -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
  <div class="container py-4" style="max-width: 900px;">
    <div class="card p-4 shadow-sm">
      <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
        <img src="<?= h($SITE_LOGO) ?>" style="width:34px;height:34px;border-radius:8px;object-fit:cover" alt="Logo">
        <div>
          <h2 style="margin:0">Uniform Request Form</h2>
          <div class="text-muted">Cadets: please fill this in to request uniform.</div>
        </div>
      </div>

      <?php if ($error): ?>
        <div class="alert alert-danger"><?= h($error) ?></div>
      <?php endif; ?>

      <form method="post" enctype="multipart/form-data" class="row g-3">

        <div class="col-md-6">
          <label class="form-label">Cadet Name</label>
          <select name="cadet_id" class="form-select" required>
            <option value="">Select...</option>
            <?php foreach($cadets as $c): ?>
              <option value="<?= (int)$c['id'] ?>"><?= h($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-6">
          <label class="form-label">Email (for updates & tracking)</label>
          <input type="email" name="requester_email" class="form-control" required placeholder="you@example.com">
        </div>

        <div class="col-md-6">
          <label class="form-label">Uniform Item</label>
          <select name="item_name" class="form-select" required>
            <option value="">Select...</option>
            <?php foreach($items as $i): ?>
              <option value="<?= h($i['name']) ?>"><?= h($i['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label">Size</label>
          <input name="size" class="form-control" placeholder="e.g., 37R or M">
        </div>

        <div class="col-md-3">
          <label class="form-label">Quantity</label>
          <input type="number" name="qty" class="form-control" min="1" value="1">
        </div>

        <div class="col-12">
          <label class="form-label">Notes (optional)</label>
          <textarea name="notes" class="form-control" rows="3" placeholder="Any extra details (optional)"></textarea>
        </div>

        <div class="col-12">
          <label class="form-label">Attachment (optional)</label>
          <input type="file" name="attachment" class="form-control">
        </div>

        <div class="col-12 d-flex gap-2 flex-wrap mt-2">
          <button class="btn btn-primary">Submit Request</button>
          <a class="btn btn-outline-secondary" href="check_request.php">Check My Request</a>
          <a class="btn btn-link" href="<?= h(BASE_URL) ?>/index.php">Return to Login</a>
        </div>

      </form>
    </div>
  </div>
</body>
</html>
