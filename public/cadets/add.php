<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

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

    $stmt = $pdo->prepare("INSERT INTO cadets (name, email, rank, intake_year, head, cbw, chest, waist, inseam, shoe_size, notes) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $email, $rank, $intake_year, $head, $cbw, $chest, $waist, $inseam, $shoe_size, $notes]);
    set_flash('New cadet added successfully.');
    redirect('cadets/list.php');
}

include __DIR__ . '/../_layout_header.php';
?>
<h1>Add Cadet</h1>
<form method="post">
  <div class="row">
    <div><label>Name</label><input name="name" required></div>
    <div><label>Email</label><input name="email"></div>
    <div><label>Rank</label><input name="rank"></div>
    <div><label>Intake Year</label><input name="intake_year" type="number" value="<?= date('Y') ?>" required></div>
    <div><label>Head</label><input name="head"></div>
    <div><label>CBW</label><input name="cbw"></div>
    <div><label>Chest</label><input name="chest"></div>
    <div><label>Waist</label><input name="waist"></div>
    <div><label>Inseam</label><input name="inseam"></div>
    <div><label>Shoe Size</label><input name="shoe_size"></div>
  </div>
  <div style="margin-top:12px;"><label>Notes</label><textarea name="notes" rows="3"></textarea></div>
  <div style="margin-top:12px;">
    <a href="list.php" class="btn secondary">Cancel</a>
    <button class="btn">Save</button>
  </div>
</form>
<?php include __DIR__ . '/../_layout_footer.php';; ?>
