<?php
// Public Cadet Portal (NO LOGIN)

// correct paths — go UP from /public
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/site_settings.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title><?= htmlspecialchars($SITE_NAME ?? 'AAFC Uniform System') ?> — Cadet Portal</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- Use your existing site CSS if present -->
  <link rel="stylesheet" href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/assets/style.css">

  <style>
    body{
      background:#f4f7fc;
      font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;
      margin:0;
    }
    .topbar{
      background:#0b2e59;
      color:#fff;
      padding:14px 20px;
      display:flex;
      align-items:center;
      gap:12px;
    }
    .topbar img{
      height:36px;
      background:#fff;
      padding:4px;
      border-radius:8px;
    }
    .container{
      max-width:900px;
      margin:40px auto;
      padding:0 16px;
    }
    .card{
      background:#fff;
      border-radius:16px;
      padding:22px;
      box-shadow:0 10px 24px rgba(0,0,0,.08);
    }
    .grid{
      display:grid;
      grid-template-columns:repeat(auto-fit,minmax(260px,1fr));
      gap:18px;
      margin-top:20px;
    }
    .tile{
      border:1px solid #dbe4f2;
      border-radius:14px;
      padding:18px;
      text-decoration:none;
      color:#0b2e59;
      transition:.15s ease;
    }
    .tile:hover{
      box-shadow:0 8px 20px rgba(0,0,0,.12);
      transform:translateY(-2px);
    }
    .tile h3{
      margin:0 0 6px 0;
      font-size:18px;
    }
    .tile p{
      margin:0;
      color:#5c6f89;
      font-size:14px;
    }
    .footer{
      text-align:center;
      margin-top:18px;
      color:#7a8da8;
      font-size:12px;
    }
  </style>
</head>

<body>

<div class="topbar">
  <?php if (!empty($SITE_LOGO)): ?>
    <img src="<?= htmlspecialchars($SITE_LOGO) ?>" alt="Logo">
  <?php endif; ?>
  <strong><?= htmlspecialchars($SITE_NAME ?? 'AAFC Uniform System') ?></strong>
</div>

<div class="container">
  <div class="card">
    <h1 style="margin-top:0;">Cadet Uniform Portal</h1>
    <p style="color:#5c6f89;">
      Select one of the options below.
    </p>

    <div class="grid">
      <a class="tile" href="<?= BASE_URL ?>/request_form.php">
        <h3>Uniform Request</h3>
        <p>Request new uniform items.</p>
      </a>

      <a class="tile" href="<?= BASE_URL ?>/uniform_audit_form.php">
        <h3>Uniform Audit</h3>
        <p>Submit items you already have for approval.</p>
      </a>

      <a class="tile" href="<?= BASE_URL ?>/check_request.php">
        <h3>Check Request Status</h3>
        <p>Track an existing request using your token.</p>
      </a>

      <a class="tile" href="<?= BASE_URL ?>/index.php">
        <h3>Staff Login</h3>
        <p>Return to the staff/admin system.</p>
      </a>
    </div>
  </div>

  <div class="footer">
    © <?= date('Y') ?> <?= htmlspecialchars($SITE_NAME ?? 'AAFC Uniform System') ?>
  </div>
</div>

</body>
</html>
