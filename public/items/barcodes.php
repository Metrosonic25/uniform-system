<?php
require_once __DIR__ . '/../../includes/functions.php'; require_once __DIR__ . '/../../includes/db.php'; require_login();
$rows=$pdo->query("SELECT * FROM items ORDER BY name ASC")->fetchAll();
include __DIR__ . '/../_layout_header.php';
?>
<h1>Print Barcodes</h1>
<div class="card print-note">These are printable label sheets. For now, each label shows the item name, size, and barcode value (text). You can print to PDF from your browser.</div>
<div class="card">
  <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;">
    <?php foreach($rows as $r): ?>
      <div style="border:1px dashed var(--border);padding:10px;border-radius:8px;">
        <div><strong><?= h($r['name']) ?></strong> (<?= h($r['size']) ?>)</div>
        <div class="sub">Qty: <?= (int)$r['stock_qty'] ?></div>
        <div style="margin-top:6px;border:1px solid var(--border);padding:8px;border-radius:6px;text-align:center;letter-spacing:2px;">
          <?= h($r['barcode_value']) ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php include __DIR__ . '/../_layout_footer.php'; ?>
