<?php
require_once __DIR__ . '/../../includes/functions.php'; require_once __DIR__ . '/../../includes/db.php'; require_login();
$rows=$pdo->query("SELECT i.*, c.name AS cadet_name, it.name AS item_name, it.size AS item_size FROM issues i JOIN cadets c ON c.id=i.cadet_id JOIN items it ON it.id=i.item_id ORDER BY i.issued_at DESC")->fetchAll();
include __DIR__ . '/../_layout_header.php';
?>
<h1>Issues</h1>
<div class="card" style="margin-bottom:12px;"><a class="btn success" href="<?= BASE_URL ?>/issues/add.php">New Issue</a></div>
<table class="table">
  <tr><th>Cadet</th><th>Item</th><th>Qty</th><th>Issued</th><th>Returned</th><th>Actions</th></tr>
  <?php foreach($rows as $r): ?>
  <tr>
    <td><?= h($r['cadet_name']) ?></td>
    <td><?= h($r['item_name']) ?> (<?= h($r['item_size']) ?>)</td>
    <td><?= (int)$r['qty'] ?></td>
    <td><?= h($r['issued_at']) ?></td>
    <td><?= $r['returned_at'] ? h($r['returned_at']) : '—' ?></td>
    <td><?php if(!$r['returned_at']): ?><a href="<?= BASE_URL ?>/issues/return.php?id=<?= (int)$r['id'] ?>">Mark Returned</a><?php endif; ?></td>
  </tr>
  <?php endforeach; ?>
</table>
<?php include __DIR__ . '/../_layout_footer.php'; ?>
