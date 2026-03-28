<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/db.php';
require_login();

$search = trim($_GET['search'] ?? '');
if ($search) {
    $stmt = $pdo->prepare("SELECT * FROM cadets WHERE name LIKE ? OR email LIKE ? ORDER BY name");
    $stmt->execute(["%$search%", "%$search%"]);
} else {
    $stmt = $pdo->query("SELECT * FROM cadets ORDER BY name");
}
$cadets = $stmt->fetchAll();

include __DIR__ . '/../_layout_header.php';
?>

<h2 class="mb-3">Cadets</h2>

<form method="get" class="search-row">
  <input type="text" name="q" class="form-control" placeholder="Search cadets..." value="<?= h($_GET['q'] ?? '') ?>">
  <button type="submit" class="btn btn-primary">Search</button>
  <a href="add.php" class="btn btn-success">+ Add Cadet</a>
</form>


<table class="table table-striped align-middle">
    <thead>
        <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Cadet ID</th>
            <th>Rank</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($cadets): ?>
            <?php foreach ($cadets as $cadet): ?>
                <tr>
                    <td>
                        <a href="view.php?id=<?= $cadet['id'] ?>" class="fw-semibold text-decoration-none">
                            <?= htmlspecialchars($cadet['name']) ?>
                        </a>
                    </td>
                    <td><?= htmlspecialchars($cadet['email']) ?></td>
                    <td><?= htmlspecialchars($cadet['cadet_id'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($cadet['rank']) ?></td>
                    <td>
                        <a href="view.php?id=<?= $cadet['id'] ?>">View</a> |
                        <a href="edit.php?id=<?= $cadet['id'] ?>">Edit</a> |
                        <a href="delete.php?id=<?= $cadet['id'] ?>" class="text-danger" onclick="return confirm('Delete this cadet?')">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="5" class="text-center text-muted">No cadets found.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php include __DIR__ . '/../_layout_footer.php'; ?>
