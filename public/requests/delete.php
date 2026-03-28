<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_admin();
$id=(int)($_GET['id']??0); $pdo->prepare("DELETE FROM requests WHERE id=?")->execute([$id]); set_flash('Request deleted'); redirect('requests/list.php');
