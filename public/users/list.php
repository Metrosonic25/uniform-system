<?php
require_once __DIR__ . '/../../includes/functions.php'; require_once __DIR__ . '/../../includes/db.php'; require_admin();
$rows=$pdo->query("SELECT id,username,role,created_at FROM users ORDER BY created_at DESC")->fetchAll();
include __DIR__ . '/../_layout_header.php';
?>
<h1>User Management</h1>
<div class="card" style="margin-bottom:12px;"><a class="btn success" href="<?= BASE_URL ?>/users/add.php">+ Add User</a></div>
<table class="table">
  <tr><th>Username</th><th>Role</th><th>Created</th><th>Actions</th></tr>
  <?php foreach($rows as $r): ?>
  <tr>
    <td><?= h($r['username']) ?></td>
    <td><?= h($r['role']) ?></td>
    <td><?= h($r['created_at']) ?></td>
    <td class="actions">
      <a style="color:var(--danger)" href="<?= BASE_URL ?>/users/delete.php?id=<?= (int)$r['id'] ?>" onclick="return confirm('Delete user?')">Delete</a>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
<?php include __DIR__ . '/../_layout_footer.php'; ?>
