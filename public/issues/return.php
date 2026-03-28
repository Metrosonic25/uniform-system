<?php
declare(strict_types=1);

// Correct paths (go up TWO levels)
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';


function back(int $cadet_id, string $msg, bool $err = false): void {
  $base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
  $url  = $base . "/cadets/view.php?id=" . $cadet_id;
  $url .= ($err ? '&err=' : '&msg=') . urlencode($msg);
  header("Location: $url");
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  exit('Method Not Allowed');
}

$issue_id = (int)($_POST['issue_id'] ?? 0);
$cadet_id = (int)($_POST['cadet_id'] ?? 0);

if ($issue_id <= 0 || $cadet_id <= 0) {
  back($cadet_id, 'Invalid return request.', true);
}

try {
  $pdo->beginTransaction();

  // Lock issued row
  $st = $pdo->prepare("
    SELECT item_id, qty, returned_at
    FROM issues
    WHERE id = ? AND cadet_id = ?
    FOR UPDATE
  ");
  $st->execute([$issue_id, $cadet_id]);
  $issue = $st->fetch(PDO::FETCH_ASSOC);

  if (!$issue) {
    $pdo->rollBack();
    back($cadet_id, 'Issued record not found.', true);
  }

  if (!empty($issue['returned_at'])) {
    $pdo->rollBack();
    back($cadet_id, 'Item already returned.', true);
  }

  // Put stock back
  $pdo->prepare("
    UPDATE items
    SET stock_qty = stock_qty + ?
    WHERE id = ?
  ")->execute([
    (int)$issue['qty'],
    (int)$issue['item_id']
  ]);

  // Mark returned
  $pdo->prepare("
    UPDATE issues
    SET returned_at = NOW()
    WHERE id = ?
  ")->execute([$issue_id]);

  $pdo->commit();
  back($cadet_id, 'Uniform returned to stock.');

} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  back($cadet_id, 'Return failed: ' . $e->getMessage(), true);
}
