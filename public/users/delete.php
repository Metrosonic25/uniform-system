<?php
require_once __DIR__ . '/../../includes/functions.php'; require_once __DIR__ . '/../../includes/db.php'; require_admin();
$id=(int)($_GET['id']??0); $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]); set_flash('User deleted'); redirect('users/list.php');
