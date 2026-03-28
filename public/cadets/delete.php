<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php'; // ✅ flash functions live here now
require_once __DIR__ . '/../../includes/auth.php';
require_login();
$id=(int)($_GET['id']??0); $pdo->prepare("DELETE FROM cadets WHERE id=?")->execute([$id]); set_flash('Cadet deleted'); redirect('cadets/list.php');
