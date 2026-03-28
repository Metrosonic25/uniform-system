<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';   // 👈 This one loads set_flash()
require_login();
$id=(int)($_GET['id']??0); $st=$pdo->prepare("SELECT * FROM items WHERE id=?"); $st->execute([$id]); $it=$st->fetch(); if(!$it){ http_response_code(404); echo "Not found"; exit; }
if (is_post()){
  $name=sanitize($_POST['name']??''); $size=sanitize($_POST['size']??''); $qty=(int)($_POST['stock_qty']??0);
  $pdo->prepare("UPDATE items SET name=?, size=?, stock_qty=? WHERE id=?")->execute([$name,$size,$qty,$id]);
  set_flash('Item updated'); redirect('items/list.php');
}
include __DIR__ . '/../_layout_header.php';
?>
<h1>Edit Item</h1>
<div class="card"><form method="post" class="row">
  <div><label>Name</label><input name="name" value="<?= h($it['name']) ?>" required></div>
  <div><label>Size</label><input name="size" value="<?= h($it['size']) ?>"></div>
  <div><label>Stock Qty</label><input type="number" name="stock_qty" min="0" value="<?= (int)$it['stock_qty'] ?>"></div>
  <div style="grid-column:1 / -1;margin-top:8px;"><button class="btn">Update</button></div>
</form></div>
<?php include __DIR__ . '/../_layout_footer.php'; ?>
