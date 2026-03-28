<?php
declare(strict_types=1);

// Correct paths (go up TWO levels from /public/issues)
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';



function redirect_back(int $cadet_id, string $msg, bool $error = false): void {
    $base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
    $url  = $base . "/cadets/view.php?id=" . $cadet_id;
    $url .= ($error ? '&err=' : '&msg=') . urlencode($msg);
    header("Location: $url");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

$cadet_id   = (int)($_POST['cadet_id'] ?? 0);
$item_id    = (int)($_POST['item_id'] ?? 0);
$qty        = max(1, (int)($_POST['qty'] ?? 1));
$size_label = trim($_POST['size_label'] ?? '');

if ($cadet_id <= 0 || $item_id <= 0) {
    redirect_back($cadet_id, 'Invalid issue request.', true);
}

try {
    $pdo->beginTransaction();

    // Lock item row
    $st = $pdo->prepare("SELECT stock_qty FROM items WHERE id = ? FOR UPDATE");
    $st->execute([$item_id]);
    $item = $st->fetch(PDO::FETCH_ASSOC);

    if (!$item) {
        $pdo->rollBack();
        redirect_back($cadet_id, 'Item not found.', true);
    }

    if ((int)$item['stock_qty'] < $qty) {
        $pdo->rollBack();
        redirect_back($cadet_id, 'Not enough stock available.', true);
    }

    // Reduce stock
    $pdo->prepare(
        "UPDATE items SET stock_qty = stock_qty - ? WHERE id = ?"
    )->execute([$qty, $item_id]);

    // Insert issued record
    $pdo->prepare("
        INSERT INTO issues (cadet_id, item_id, size_label, qty, issued_at)
        VALUES (?, ?, ?, ?, NOW())
    ")->execute([
        $cadet_id,
        $item_id,
        $size_label !== '' ? $size_label : null,
        $qty
    ]);

    $pdo->commit();
    redirect_back($cadet_id, 'Uniform issued successfully.');

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    redirect_back($cadet_id, 'Issue failed: ' . $e->getMessage(), true);
}
