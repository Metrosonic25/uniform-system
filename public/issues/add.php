<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

// Fetch cadets and items
$cadets = $pdo->query("SELECT id, name, rank FROM cadets ORDER BY name ASC")->fetchAll();
$items = $pdo->query("SELECT id, name, size, stock_qty FROM items ORDER BY name ASC, size ASC")->fetchAll();

if (is_post()) {
    $cadet_id = $_POST['cadet_id'] ?? '';
    $item_id = $_POST['item_id'] ?? '';
    $qty = (int)($_POST['qty'] ?? 1);

    // Fetch size automatically from the selected item
    $size_label = '';
    if ($item_id) {
        $stmt = $pdo->prepare("SELECT size FROM items WHERE id = ?");
        $stmt->execute([$item_id]);
        $size_label = $stmt->fetchColumn();
    }

    if ($cadet_id && $item_id) {
        $stmt = $pdo->prepare("INSERT INTO issues (cadet_id, item_id, size_label, qty, issued_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$cadet_id, $item_id, $size_label, $qty]);

        // Optional: reduce stock
        $pdo->prepare("UPDATE items SET stock_qty = stock_qty - ? WHERE id = ?")->execute([$qty, $item_id]);

        set_flash('Uniform item issued successfully.');
        redirect('issues/list.php');
    } else {
        set_flash('Please select a cadet and item.');
    }
}

include __DIR__ . '/../_layout_header.php';
?>

<div class="container">
  <div class="card" style="max-width:700px;margin:auto;">
    <h2>Issue Uniform Item</h2>
    <form method="post">
      <div class="row">
        <div>
          <label for="cadet_id">Cadet</label>
          <select name="cadet_id" id="cadet_id" required>
            <option value="">Select Cadet</option>
            <?php foreach ($cadets as $c): ?>
              <option value="<?= h($c['id']) ?>"><?= h($c['rank'] . ' ' . $c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label for="item_id">Item</label>
          <select name="item_id" id="item_id" required onchange="updateSize()">
            <option value="">Select Item</option>
            <?php foreach ($items as $i): ?>
              <option value="<?= h($i['id']) ?>" data-size="<?= h($i['size']) ?>">
                <?= h($i['name'] . ' — ' . $i['size'] . ' (' . $i['stock_qty'] . ' in stock)') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="row">
        <div>
          <label for="size_label">Size</label>
          <input type="text" name="size_label" id="size_label" readonly placeholder="Auto-filled from stock list">
        </div>
        <div>
          <label for="qty">Quantity</label>
          <input type="number" name="qty" id="qty" value="1" min="1" required>
        </div>
      </div>

      <button type="submit" class="btn success">Issue Item</button>
      <a href="list.php" class="btn secondary">Cancel</a>
    </form>
  </div>
</div>

<script>
function updateSize() {
  const select = document.getElementById('item_id');
  const sizeField = document.getElementById('size_label');
  const selected = select.options[select.selectedIndex];
  sizeField.value = selected.getAttribute('data-size') || '';
}
</script>

<?php include __DIR__ . '/../_layout_footer.php'; ?>

