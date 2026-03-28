<?php
require_once __DIR__ . '/../../includes/functions.php'; require_once __DIR__ . '/../../includes/db.php'; require_login();
$rows=$pdo->query("SELECT r.*, c.name AS cadet_name FROM requests r JOIN cadets c ON c.id=r.cadet_id ORDER BY r.created_at DESC")->fetchAll();
include __DIR__ . '/../_layout_header.php';
?>
<h1>Uniform Requests</h1>
<div class="card" style="margin-bottom:12px;"><a class="btn secondary" href="<?= BASE_URL ?>/request_form.php" target="_blank">Open Public Form</a></div>
<table class="table">
  <tr><th>Date</th><th>Cadet</th><th>Item</th><th>Size</th><th>Qty</th><th>Status</th><th>Attachment</th><th>Actions</th></tr>
  <?php foreach($rows as $r): ?>
  <tr>
    <td><?= h($r['created_at']) ?></td>
    <td><a href="<?= BASE_URL ?>/cadets/view.php?id=<?= (int)$r['cadet_id'] ?>"><?= h($r['cadet_name']) ?></a></td>
    <td><?= h($r['item_name']) ?></td>
    <td><?= h($r['size']) ?></td>
    <td><?= (int)$r['qty'] ?></td>
    <td><span class="badge"><?= h($r['status']) ?></span></td>
    <td>
      <?php if (!empty($r['attachment_path'])): ?>
        <a href="<?= str_replace('/public','',BASE_URL) . '/' . ltrim($r['attachment_path'],'/') ?>" target="_blank">Open</a>
      <?php else: ?>—<?php endif; ?>
    </td>
<td class="actions">
  <a href="<?= BASE_URL ?>/requests/edit.php?id=<?= (int)$r['id'] ?>">Edit</a>

  <?php if ($r['status']==='pending' && $_SESSION['user']['role']==='admin'): ?>
    | <a href="<?= BASE_URL ?>/requests/approve.php?id=<?= (int)$r['id'] ?>">Approve</a>
  <?php endif; ?>

  | <a style="color:var(--danger)" href="<?= BASE_URL ?>/requests/delete.php?id=<?= (int)$r['id'] ?>" onclick="return confirm('Delete request?')">Delete</a>
</td>
  </tr>
  <?php endforeach; ?>
</table>
<?php include __DIR__ . '/../_layout_footer.php'; ?>
