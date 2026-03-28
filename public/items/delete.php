<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/db.php';
require_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Delete item
$stmt = $pdo->prepare("DELETE FROM items WHERE id = ?");
$stmt->execute([$id]);

// Redirect back to list with a simple message
header("Location: list.php?msg=deleted");
exit;
?>


