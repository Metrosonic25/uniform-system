<?php
require_once __DIR__ . '/../../includes/site_settings.php';  // 👈 defines $SITE_NAME and $SITE_LOGO
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';      // 👈 defines h()
require_once __DIR__ . '/../../includes/auth.php';
require_login();
?><!DOCTYPE html><html><head><meta charset="utf-8"><title><?= htmlspecialchars($SITE_NAME) ?> — Report</title><link rel="stylesheet" href="<?= BASE_URL ?>/assets/style.css">
<style> @media print{ .no-print{display:none} .card{box-shadow:none;border:0} } .report-head{display:flex;align-items:center;gap:12px;margin-bottom:10px} .report-head img{width:36px;height:36px;border-radius:6px} .report-meta{font-size:12px;color:#6b7a90}</style></head><body><div class="container"><div class="card">
<div class="report-head"><img src="<?= htmlspecialchars($SITE_LOGO) ?>" alt=""><div><h2 style="margin:0"><?= htmlspecialchars($SITE_NAME) ?></h2><div class="report-meta">Printed: <?= date('Y-m-d H:i') ?></div></div></div>
<?php
$id=(int)($_GET['id']??0);
$c=$pdo->prepare("SELECT * FROM cadets WHERE id=?"); $c->execute([$id]); $cad=$c->fetch();
$rows=$pdo->prepare("SELECT i.*, it.name AS item_name, it.size AS item_size FROM issues i JOIN items it ON it.id=i.item_id WHERE i.cadet_id=? ORDER BY i.issued_at DESC"); $rows->execute([$id]); $hist=$rows->fetchAll();
?>
<h3>Issue Report — <?= h($cad['name'] ?? ('Cadet #'.$id)) ?></h3>
<table class="table">
  <tr><th>Date</th><th>Item</th><th>Size</th><th>Qty</th><th>Status</th></tr>
  <?php foreach($hist as $r): ?><tr>
    <td><?= h($r['issued_at']) ?></td><td><?= h($r['item_name']) ?></td><td><?= h($r['item_size']) ?></td><td><?= (int)$r['qty'] ?></td><td><?= $r['returned_at'] ? 'Returned' : 'Issued' ?></td>
  </tr><?php endforeach; ?>
</table>
<div class="no-print" style="margin-top:10px"><button onclick="window.print()" class="btn">Print / Save as PDF</button></div>
</div></div></body></html>
