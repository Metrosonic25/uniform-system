<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/site_settings.php';

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$token = trim($_POST['token'] ?? '');
$email = trim($_POST['email'] ?? '');
$results = [];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if ($token !== '') {
    $stmt = $pdo->prepare("SELECT tracking_token, item_name, size, qty, status, created_at, updated_at
                           FROM requests
                           WHERE tracking_token = ?
                           LIMIT 1");
    $stmt->execute([$token]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) $results = [$row];
    else $error = 'No request found for that token.';
  } elseif ($email !== '') {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $error = 'Please enter a valid email.';
    } else {
      $stmt = $pdo->prepare("SELECT tracking_token, item_name, size, qty, status, created_at, updated_at
                             FROM requests
                             WHERE requester_email = ?
                             ORDER BY created_at DESC
                             LIMIT 25");
      $stmt->execute([$email]);
      $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
      if (!$results) $error = 'No requests found for that email.';
    }
  } else {
    $error = 'Enter a token OR an email.';
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($SITE_NAME) ?> — Check Request</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/style.css">
</head>
<body>
  <div class="wrap">
    <div class="card">
      <h2>Check Your Uniform Request</h2>
      <p class="sub">Paste your tracking token, or enter your email to view recent requests.</p>

      <?php if ($error): ?>
        <div class="msg warn"><?= h($error) ?></div>
      <?php endif; ?>

      <form method="post" style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
        <div>
          <label>Tracking Token</label>
          <input name="token" value="<?= h($token) ?>" placeholder="Paste token here">
        </div>
        <div>
          <label>Email</label>
          <input name="email" value="<?= h($email) ?>" placeholder="you@example.com">
        </div>

        <div style="grid-column:1/-1;margin-top:10px;display:flex;gap:10px;flex-wrap:wrap;">
          <button class="btn">Check</button>
          <a class="btn" href="request_form.php" style="background:#fff;color:#002a5c;border:1px solid #c7d2e5;">Back to Request Form</a>
        </div>
      </form>

      <?php if ($results): ?>
        <hr style="margin:16px 0;">
        <h3 style="margin:0 0 10px;">Results</h3>
        <div style="overflow:auto;">
          <table class="table" style="min-width:720px;">
            <thead>
              <tr>
                <th>Submitted</th>
                <th>Item</th>
                <th>Size</th>
                <th>Qty</th>
                <th>Status</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($results as $r): ?>
                <tr>
                  <td><?= h($r['created_at'] ?? '') ?></td>
                  <td><?= h($r['item_name'] ?? '') ?></td>
                  <td><?= h($r['size'] ?? '') ?></td>
                  <td><?= (int)($r['qty'] ?? 1) ?></td>
                  <td><?= h($r['status'] ?? '') ?></td>
                  <td style="white-space:nowrap;">
                    <a class="btn" href="request_status.php?t=<?= urlencode($r['tracking_token']) ?>" style="padding:6px 10px;">View</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>

      <div class="sub" style="margin-top:10px;">Return to <a href="<?= BASE_URL ?>/index.php">Login</a></div>
    </div>
  </div>
</body>
</html>
