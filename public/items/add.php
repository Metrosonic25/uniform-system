<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();
if (is_post()){
  $name=sanitize($_POST['name']??''); $size=sanitize($_POST['size']??''); $qty=(int)($_POST['stock_qty']??0);
  $barcode = 'ITM-' . strtoupper(bin2hex(random_bytes(3)));
  $pdo->prepare("INSERT INTO items (name,size,stock_qty,barcode_value) VALUES (?,?,?,?)")->execute([$name,$size,$qty,$barcode]);
  set_flash('Item added'); redirect('items/list.php');
}
include __DIR__ . '/../_layout_header.php';
?>
<h1>Add Item</h1>
<div class="card"><form method="post" class="row">
  <div><label>Name</label><input name="name" required></div>
  <div><label>Size</label><input name="size"></div>
  <div><label>Stock Qty</label><input type="number" name="stock_qty" min="0" value="0"></div>
  <div style="grid-column:1 / -1;margin-top:8px;"><button class="btn">Save</button></div>
</form></div>
<?php include __DIR__ . '/../_layout_footer.php'; ?>
