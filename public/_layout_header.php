<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/site_settings.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$flash = get_flash();
function active($needle){ return strpos($_SERVER['PHP_SELF'],$needle)!==false ? 'active' : ''; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($SITE_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/style.css">
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="brand">
      <img src="<?= htmlspecialchars($SITE_LOGO) ?>" alt="Logo">
      <div><?= htmlspecialchars($SITE_NAME) ?></div>
    </div>
    <nav class="side-links">
      <a class="<?= active('dashboard.php') ?>" href="<?= BASE_URL ?>/dashboard.php">Dashboard</a>
      <a class="<?= active('/cadets/') ?>" href="<?= BASE_URL ?>/cadets/list.php">Cadets</a>
      <a class="<?= active('/items/') ?>" href="<?= BASE_URL ?>/items/list.php">Stock</a>
      <a class="<?= active('/issues/') ?>" href="<?= BASE_URL ?>/issues/add.php">Issue Uniform</a>
      <a class="<?= active('/requests/') ?>" href="<?= BASE_URL ?>/requests/list.php">Uniform Requests</a>
      <a class="<?= active('/reports/') ?>" href="<?= BASE_URL ?>/reports/index.php">Reports</a>
      <a class="<?= active('/barcodes/') ?>" href="<?= BASE_URL ?>/items/barcodes.php">Print Barcodes</a>
      <div class="side-section-title">Settings</div>
      <?php if (!empty($_SESSION['user']) && $_SESSION['user']['role']==='admin'): ?>
<a class="<?= active('/users/') ?>" href="<?= BASE_URL ?>/users/list.php">User Management</a>
<a class="<?= active('/settings/') ?>" href="<?= BASE_URL ?>/settings/system.php">System Settings</a>
<a class="<?= active('/settings/size_map.php') ?>" href="<?= BASE_URL ?>/settings/size_map.php">Uniform Size Map Settings</a>
<a class="<?= active('/cadets/import.php') ?>" href="<?= BASE_URL ?>/cadets/import.php">Import Cadets (CSV)</a>
      <?php endif; ?>
    </nav>
    <div class="side-footer">
      <a href="<?= BASE_URL ?>/request_form.php">Public Request Form</a><br>
      <?php if (!empty($_SESSION['user'])): ?>
        <a class="logout" href="<?= BASE_URL ?>/logout.php">Logout</a>
      <?php endif; ?>
    </div>
  </aside>
  <main class="main">
    <div class="topbar">
      <div class="topbar-title"><?= htmlspecialchars($SITE_NAME) ?></div>
      <div class="topbar-right">
        <?php if (!empty($_SESSION['user'])): ?>
          <span class="badge"><?= htmlspecialchars($_SESSION['user']['username']) ?> (<?= htmlspecialchars($_SESSION['user']['role']) ?>)</span>
        <?php endif; ?>
      </div>
    </div>
    <div class="container">
      <?php if ($flash): ?>
      <div class="alert" style="margin-bottom:14px;"><strong><?= htmlspecialchars($flash['type']) ?>:</strong> <?= htmlspecialchars($flash['msg']) ?></div>
      <?php endif; ?>
