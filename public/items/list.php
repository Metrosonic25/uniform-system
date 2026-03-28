<?php
require_once __DIR__ . '/../../includes/functions.php'; require_once __DIR__ . '/../../includes/db.php'; require_login();
$rows=$pdo->query("SELECT * FROM items ORDER BY name ASC")->fetchAll();
include __DIR__ . '/../_layout_header.php';
?>
<h1>Stock</h1>
<div class="card" style="margin-bottom:12px;"><a class="btn success" href="<?= BASE_URL ?>/items/add.php">+ Add Item</a></div>
<table class="table">
  <tr><th>Name</th><th>Size</th><th>Stock</th><th>Barcode</th><th>Actions</th></tr>
  <?php foreach($rows as $r): ?>
  <tr>
    <td><?= h($r['name']) ?></td>
    <td><?= h($r['size']) ?></td>
    <td><?= (int)$r['stock_qty'] ?></td>
    <td><?= h($r['barcode_value']) ?></td>
    <td class="actions">
      <a href="<?= BASE_URL ?>/items/edit.php?id=<?= (int)$r['id'] ?>">Edit</a>
      <a style="color:var(--danger)" href="<?= BASE_URL ?>/items/delete.php?id=<?= (int)$r['id'] ?>" onclick="return confirm('Delete item?')">Delete</a>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
<?php include __DIR__ . '/../_layout_footer.php'; ?>
