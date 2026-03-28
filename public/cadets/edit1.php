<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM cadets WHERE id = ?");
$stmt->execute([$id]);
$c = $stmt->fetch();
if (!$c) { set_flash('Cadet not found.'); redirect('cadets/list.php'); }

if (is_post()) {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $rank = sanitize($_POST['rank'] ?? '');
    $intake_year = sanitize($_POST['intake_year'] ?? date('Y'));
    $head = sanitize($_POST['head'] ?? '');
    $cbw = sanitize($_POST['cbw'] ?? '');
    $chest = sanitize($_POST['chest'] ?? '');
    $waist = sanitize($_POST['waist'] ?? '');
    $inseam = sanitize($_POST['inseam'] ?? '');
    $shoe_size = sanitize($_POST['shoe_size'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');

    $stmt = $pdo->prepare("UPDATE cadets SET name=?, email=?, rank=?, intake_year=?, head=?, cbw=?, chest=?, waist=?, inseam=?, shoe_size=?, notes=? WHERE id=?");
    $stmt->execute([$name, $email, $rank, $intake_year, $head, $cbw, $chest, $waist, $inseam, $shoe_size, $notes, $id]);
    set_flash('Cadet updated successfully.');
    redirect('cadets/list.php');
}

include __DIR__ . '/../_layout_header.php';
?>
<h1>Edit Cadet</h1>
<form method="post">
  <div class="row">
    <div><label>Name</label><input name="name" value="<?= h($c['name']) ?>" required></div>
    <div><label>Email</label><input name="email" value="<?= h($c['email']) ?>"></div>
    <div><label>Rank</label><input name="rank" value="<?= h($c['rank']) ?>"></div>
    <div><label>Intake Year</label><input name="intake_year" type="number" value="<?= h($c['intake_year']) ?>"></div>
    <div><label>Head</label><input name="head" value="<?= h($c['head']) ?>"></div>
    <div><label>CBW</label><input name="cbw" value="<?= h($c['cbw']) ?>"></div>
    <div><label>Chest</label><input name="chest" value="<?= h($c['chest']) ?>"></div>
    <div><label>Waist</label><input name="waist" value="<?= h($c['waist']) ?>"></div>
    <div><label>Inseam</label><input name="inseam" value="<?= h($c['inseam']) ?>"></div>
    <div><label>Shoe Size</label><input name="shoe_size" value="<?= h($c['shoe_size']) ?>"></div>
  </div>
  <div style="margin-top:12px;"><label>Notes</label><textarea name="notes" rows="3"><?= h($c['notes']) ?></textarea></div>
  <div style="margin-top:12px;">
    <a href="list.php" class="btn secondary">Cancel</a>
    <button class="btn">Update</button>
  </div>
</form>
<?php include __DIR__ . '/../_layout_footer.php';?>
