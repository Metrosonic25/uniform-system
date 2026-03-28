<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/db.php';
require_login();

$id = $_GET['id'] ?? null;
if (!$id || !ctype_digit($id)) {
    exit("Invalid request ID");
}

$stmt = $pdo->prepare("SELECT * FROM requests WHERE id = :id");
$stmt->execute(['id' => $id]);
$request = $stmt->fetch();

if (!$request) {
    exit("Request not found");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_name = trim($_POST['item_name']);
    $size      = trim($_POST['size']);
    $qty       = (int) $_POST['qty'];

    $update = $pdo->prepare("
        UPDATE requests
        SET item_name = :item_name,
            size = :size,
            qty = :qty
        WHERE id = :id
    ");

    $update->execute([
        'item_name' => $item_name,
        'size'      => $size,
        'qty'       => $qty,
        'id'        => $id
    ]);

    header("Location: " . BASE_URL . "/requests/list.php");
    exit;
}

include __DIR__ . '/../_layout_header.php';
?>

<h1>Edit Uniform Request</h1>

<form method="post" class="card" style="padding:20px; max-width:500px;">
    <div class="mb-3">
        <label>Item</label>
        <input type="text" name="item_name" class="form-control"
               value="<?= h($request['item_name']) ?>">
    </div>

    <div class="mb-3">
        <label>Size</label>
        <input type="text" name="size" class="form-control"
               value="<?= h($request['size']) ?>">
    </div>

    <div class="mb-3">
        <label>Quantity</label>
        <input type="number" name="qty" min="1" class="form-control"
               value="<?= h($request['qty']) ?>">
    </div>

    <button class="btn primary">Save</button>
    <a href="<?= BASE_URL ?>/requests/list.php" class="btn">Cancel</a>
</form>

<?php include __DIR__ . '/../_layout_footer.php'; ?>
