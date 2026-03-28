<?php
require_once __DIR__ . '/../../includes/functions.php'; require_once __DIR__ . '/../../includes/db.php'; require_login();
$id=(int)($_GET['id']??0);
if (!empty($_FILES['photo']['name'])){
  $dir = dirname(__DIR__,2) . '/uploads/cadets';
  if (!is_dir($dir)) @mkdir($dir,0777,true);
  $fn = time().'_'.preg_replace('/[^a-zA-Z0-9._-]/','_', $_FILES['photo']['name']);
  $target = $dir . '/' . $fn;
  if (move_uploaded_file($_FILES['photo']['tmp_name'],$target)){
    $rel = '/AAFC_Uniform_System_v6/uploads/cadets/'.$fn;
    $pdo->prepare("UPDATE cadets SET profile_image=? WHERE id=?")->execute([$rel,$id]);
  }
}
set_flash('Photo updated'); redirect('cadets/view.php?id='.$id);
