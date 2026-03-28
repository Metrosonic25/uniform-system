<?php
require_once __DIR__ . '/../../includes/site_settings.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';  // 👈 this defines h()
?> ?><!DOCTYPE html><html><head><meta charset="utf-8"><title><?= htmlspecialchars($SITE_NAME) ?> — Report</title><link rel="stylesheet" href="<?= BASE_URL ?>/assets/style.css">
<style> @media print{ .no-print{display:none} .card{box-shadow:none;border:0} } .report-head{display:flex;align-items:center;gap:12px;margin-bottom:10px} .report-head img{width:36px;height:36px;border-radius:6px} .report-meta{font-size:12px;color:#6b7a90}</style></head><body><div class="container"><div class="card">
<div class="report-head"><img src="<?= htmlspecialchars($SITE_LOGO) ?>" alt=""><div><h2 style="margin:0"><?= htmlspecialchars($SITE_NAME) ?></h2><div class="report-meta">Printed: <?= date('Y-m-d H:i') ?></div></div></div>
<?php $rows=$pdo->query("SELECT name,size,stock_qty,barcode_value FROM items ORDER BY name ASC")->fetchAll(); ?>
<h3>Stock Report</h3>
<table class="table">
  <tr><th>Item</th><th>Size</th><th>Stock</th><th>Barcode</th></tr>
  <?php foreach($rows as $r): ?>
  <tr><td><?= h($r['name']) ?></td><td><?= h($r['size']) ?></td><td><?= (int)$r['stock_qty'] ?></td><td><?= h($r['barcode_value']) ?></td></tr>
  <?php endforeach; ?>
</table>
<div class="no-print" style="margin-top:10px"><button onclick="window.print()" class="btn">Print / Save as PDF</button></div>
</div></div></body></html>
