<?php
require_once __DIR__ . '/../../includes/site_settings.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';  // 👈 this defines h()
?> ?><!DOCTYPE html><html><head><meta charset="utf-8"><title><?= htmlspecialchars($SITE_NAME) ?> — Report</title><link rel="stylesheet" href="<?= BASE_URL ?>/assets/style.css">
<style> @media print{ .no-print{display:none} .card{box-shadow:none;border:0} } .report-head{display:flex;align-items:center;gap:12px;margin-bottom:10px} .report-head img{width:36px;height:36px;border-radius:6px} .report-meta{font-size:12px;color:#6b7a90}</style></head><body><div class="container"><div class="card">
<div class="report-head"><img src="<?= htmlspecialchars($SITE_LOGO) ?>" alt=""><div><h2 style="margin:0"><?= htmlspecialchars($SITE_NAME) ?></h2><div class="report-meta">Printed: <?= date('Y-m-d H:i') ?></div></div></div>
<?php
$rows=$pdo->query("SELECT id,name,email,phone,rank,head,cbw,chest,waist,inseam,shoe_size FROM cadets ORDER BY name ASC")->fetchAll();
?>
<h3>Cadet List</h3>
<table class="table">
  <tr><th>Name</th><th>Rank</th><th>Email</th><th>Phone</th><th>Head</th><th>CBW</th><th>Chest</th><th>Waist</th><th>Inseam</th><th>Shoe</th></tr>
  <?php foreach($rows as $r): ?>
  <tr>
    <td><?= h($r['name']) ?></td><td><?= h($r['rank']) ?></td><td><?= h($r['email']) ?></td><td><?= h($r['phone']) ?></td>
    <td><?= h($r['head']) ?></td><td><?= h($r['cbw']) ?></td><td><?= h($r['chest']) ?></td><td><?= h($r['waist']) ?></td><td><?= h($r['inseam']) ?></td><td><?= h($r['shoe_size']) ?></td>
  </tr>
  <?php endforeach; ?>
</table>
<div class="no-print" style="margin-top:10px"><button onclick="window.print()" class="btn">Print / Save as PDF</button></div>
</div></div></body></html>
