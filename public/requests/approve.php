<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_admin();
$id=(int)($_GET['id']??0);
$st=$pdo->prepare("SELECT * FROM requests WHERE id=?"); $st->execute([$id]); $r=$st->fetch();
if(!$r || $r['status']!=='pending'){ set_flash('Invalid request','error'); redirect('requests/list.php'); }
$item=$pdo->prepare("SELECT * FROM items WHERE name=? AND size=? LIMIT 1"); $item->execute([$r['item_name'],$r['size']]); $it=$item->fetch();
$pdo->beginTransaction();
try{
  if($it && $it['stock_qty']>=$r['qty']){
    $pdo->prepare("INSERT INTO issues (cadet_id,item_id,qty,issued_at) VALUES (?,?,?,NOW())")->execute([$r['cadet_id'],$it['id'],$r['qty']]);
    $pdo->prepare("UPDATE items SET stock_qty=stock_qty-? WHERE id=?")->execute([$r['qty'],$it['id']]);
  }
  $pdo->prepare("UPDATE requests SET status='approved' WHERE id=?")->execute([$id]);
  $pdo->commit(); set_flash('Request approved');
}catch(Exception $e){ $pdo->rollBack(); set_flash('Approval failed: '.$e->getMessage(),'error'); }
redirect('requests/list.php');
