<?php
// /public/cadets/edit.php (AAFC Uniform System v6)
// Full edit page with optional Cadet ID + Neck + Height + Gender.

$APP_ROOT = realpath(__DIR__ . '/../../');
require_once $APP_ROOT . '/config.php';
require_once $APP_ROOT . '/includes/db.php';
require_once $APP_ROOT . '/includes/functions.php';
require_once $APP_ROOT . '/includes/site_settings.php';

require_login();

$page_title = 'Edit Cadet';

function aafc_col_exists(PDO $pdo, string $table, string $col): bool {
  try {
    $db = $pdo->query('SELECT DATABASE()')->fetchColumn();
    if (!$db) return false;
    $st = $pdo->prepare('SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? AND COLUMN_NAME=? LIMIT 1');
    $st->execute([$db, $table, $col]);
    return (bool)$st->fetchColumn();
  } catch (Throwable $e) {
    return false;
  }
}

function aafc_norm_gender($g): string {
  $g = strtolower(trim((string)$g));
  if ($g === 'f' || $g === 'female' || $g === 'woman' || $g === 'women') return 'female';
  if ($g === 'm' || $g === 'male' || $g === 'man' || $g === 'men') return 'male';
  return '';
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { http_response_code(400); echo 'Missing cadet id.'; exit; }

$stmt = $pdo->prepare('SELECT * FROM cadets WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$c = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$c) { http_response_code(404); echo 'Cadet not found.'; exit; }

$has_cadet_id = array_key_exists('cadet_id', $c) || aafc_col_exists($pdo, 'cadets', 'cadet_id');
$has_neck     = array_key_exists('neck', $c) || aafc_col_exists($pdo, 'cadets', 'neck');
$has_height   = array_key_exists('height', $c) || aafc_col_exists($pdo, 'cadets', 'height');
$has_gender   = array_key_exists('gender', $c) || aafc_col_exists($pdo, 'cadets', 'gender');

// profile image column (support common ones)
$photo_col = null;
foreach (['profile_image','profile_photo','photo_path','photo','profile_pic'] as $pc) {
  if (array_key_exists($pc, $c) || aafc_col_exists($pdo, 'cadets', $pc)) { $photo_col = $pc; break; }
}

$msg = '';
$err = '';

if (is_post()) {
  $name        = sanitize($_POST['name'] ?? '');
  $email       = sanitize($_POST['email'] ?? '');
  $rank        = sanitize($_POST['rank'] ?? '');
  $intake_year = sanitize($_POST['intake_year'] ?? (string)date('Y'));

  $cadet_id   = $has_cadet_id ? sanitize($_POST['cadet_id'] ?? '') : '';

  // measurements
  $head      = sanitize($_POST['head'] ?? '');
  $cbw       = sanitize($_POST['cbw'] ?? '');
  $chest     = sanitize($_POST['chest'] ?? '');
  $waist     = sanitize($_POST['waist'] ?? '');
  $inseam    = sanitize($_POST['inseam'] ?? '');
  $shoe_size = sanitize($_POST['shoe_size'] ?? '');
  $neck      = $has_neck ? sanitize($_POST['neck'] ?? '') : '';
  $height    = $has_height ? sanitize($_POST['height'] ?? '') : '';
  $gender    = $has_gender ? aafc_norm_gender($_POST['gender'] ?? '') : '';

  $notes     = sanitize($_POST['notes'] ?? '');

  if ($name === '') {
    $err = 'Name is required.';
  }

  // duplicate Cadet ID check
  if (!$err && $has_cadet_id && $cadet_id !== '') {
    $chk = $pdo->prepare('SELECT id FROM cadets WHERE cadet_id = ? AND id <> ? LIMIT 1');
    $chk->execute([$cadet_id, $id]);
    if ($chk->fetch(PDO::FETCH_ASSOC)) {
      $err = 'That Cadet ID already exists.';
    }
  }

  // handle photo upload
  $photo_path_to_save = null;
  if (!$err && $photo_col && !empty($_FILES['profile_photo']['name'])) {
    $uploads_dir = $APP_ROOT . '/public/uploads/cadets';
    if (!is_dir($uploads_dir)) { @mkdir($uploads_dir, 0777, true); }

    $ext = strtolower(pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['png','jpg','jpeg','webp'], true)) {
      $err = 'Photo must be PNG, JPG, or WEBP.';
    } else {
      $filename = 'cadet_' . $id . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
      $target   = rtrim($uploads_dir, '/\\') . DIRECTORY_SEPARATOR . $filename;
      if (!move_uploaded_file($_FILES['profile_photo']['tmp_name'], $target)) {
        $err = 'Could not upload photo (check uploads folder permissions).';
      } else {
        $photo_path_to_save = 'uploads/cadets/' . $filename; // stored relative to /public
      }
    }
  }

  if (!$err) {
    // Build UPDATE dynamically so placeholders always match
    $sets = [];
    $params = [];

    if (array_key_exists('name', $c))        { $sets[]='name=?';        $params[]=$name; }
    if (array_key_exists('email', $c))       { $sets[]='email=?';       $params[]=$email; }
    if (array_key_exists('rank', $c))        { $sets[]='rank=?';        $params[]=$rank; }
    if (array_key_exists('intake_year', $c)) { $sets[]='intake_year=?'; $params[]=$intake_year; }

    if ($has_cadet_id) { $sets[]='cadet_id=?'; $params[]=$cadet_id; }

    // numeric-ish fields -> store NULL if blank
    $toNull = function($v) { $v = trim((string)$v); return ($v === '') ? null : $v; };

    if (array_key_exists('head', $c))      { $sets[]='head=?';      $params[]=$toNull($head); }
    if (array_key_exists('cbw', $c))       { $sets[]='cbw=?';       $params[]=$toNull($cbw); }
    if (array_key_exists('chest', $c))     { $sets[]='chest=?';     $params[]=$toNull($chest); }
    if (array_key_exists('waist', $c))     { $sets[]='waist=?';     $params[]=$toNull($waist); }
    if (array_key_exists('inseam', $c))    { $sets[]='inseam=?';    $params[]=$toNull($inseam); }
    if (array_key_exists('shoe_size', $c)) { $sets[]='shoe_size=?'; $params[]=$toNull($shoe_size); }

    if ($has_neck)   { $sets[]='neck=?';   $params[]=$toNull($neck); }
    if ($has_height) { $sets[]='height=?'; $params[]=$toNull($height); }
    if ($has_gender) { $sets[]='gender=?'; $params[]=$gender !== '' ? ucfirst($gender) : null; }

    if (array_key_exists('notes', $c)) { $sets[]='notes=?'; $params[]=$notes; }

    if ($photo_col && $photo_path_to_save) {
      $sets[] = $photo_col . '=?';
      $params[] = $photo_path_to_save;
    }

    $params[] = $id;

    $sql = 'UPDATE cadets SET ' . implode(', ', $sets) . ' WHERE id=?';
    $up = $pdo->prepare($sql);
    $up->execute($params);

    header('Location: ' . BASE_URL . '/cadets/view.php?id=' . $id);
    exit;
  }
}

require_once $APP_ROOT . '/public/_layout_header.php';

// Refresh row for display
$stmt = $pdo->prepare('SELECT * FROM cadets WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$c = $stmt->fetch(PDO::FETCH_ASSOC);

$curGender = $has_gender ? aafc_norm_gender($c['gender'] ?? '') : '';
?>

<div class="container-xxl py-4">
  <div class="d-flex align-items-center justify-content-between mb-3">
    <div>
      <h1 class="h3 mb-0">Edit Cadet</h1>
      <div class="text-muted small">Update details and measurements.</div>
    </div>
    <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/cadets/view.php?id=<?= (int)$id ?>">Back</a>
  </div>

  <?php if ($err): ?>
    <div class="alert alert-danger"><?= h($err) ?></div>
  <?php endif; ?>

  <div class="card shadow-sm">
    <div class="card-body">
      <form method="post" enctype="multipart/form-data" class="row g-3">

        <?php if ($has_cadet_id): ?>
          <div class="col-12 col-md-4">
            <label class="form-label">Cadet ID</label>
            <input class="form-control" name="cadet_id" value="<?= h($c['cadet_id'] ?? '') ?>" required>
          </div>
        <?php endif; ?>

        <div class="col-12 col-md-<?= $has_cadet_id ? '8' : '12' ?>">
          <label class="form-label">Name</label>
          <input class="form-control" name="name" value="<?= h($c['name'] ?? '') ?>" required>
        </div>

        <div class="col-12 col-md-6">
          <label class="form-label">Email</label>
          <input class="form-control" name="email" value="<?= h($c['email'] ?? '') ?>">
        </div>

        <div class="col-12 col-md-3">
          <label class="form-label">Rank</label>
          <input class="form-control" name="rank" value="<?= h($c['rank'] ?? '') ?>">
        </div>

        <div class="col-12 col-md-3">
          <label class="form-label">Intake Year</label>
          <input class="form-control" name="intake_year" value="<?= h($c['intake_year'] ?? date('Y')) ?>">
        </div>

        <?php if ($has_gender): ?>
          <div class="col-12 col-md-4">
            <label class="form-label">Gender</label>
            <select class="form-select" name="gender">
              <option value="" <?= $curGender===''?'selected':'' ?>>—</option>
              <option value="male" <?= $curGender==='male'?'selected':'' ?>>Male</option>
              <option value="female" <?= $curGender==='female'?'selected':'' ?>>Female</option>
            </select>
            <div class="form-text">Used to prefer men's/women's items in recommendations.</div>
          </div>
        <?php endif; ?>

        <div class="col-6 col-md-2"><label class="form-label">Head</label><input class="form-control" name="head" value="<?= h($c['head'] ?? '') ?>"></div>
        <div class="col-6 col-md-2"><label class="form-label">CBW</label><input class="form-control" name="cbw" value="<?= h($c['cbw'] ?? '') ?>"></div>
        <div class="col-6 col-md-2"><label class="form-label">Chest</label><input class="form-control" name="chest" value="<?= h($c['chest'] ?? '') ?>"></div>
        <div class="col-6 col-md-2"><label class="form-label">Waist</label><input class="form-control" name="waist" value="<?= h($c['waist'] ?? '') ?>"></div>
        <div class="col-6 col-md-2"><label class="form-label">Inseam</label><input class="form-control" name="inseam" value="<?= h($c['inseam'] ?? '') ?>"></div>
        <div class="col-6 col-md-2"><label class="form-label">Shoe Size</label><input class="form-control" name="shoe_size" value="<?= h($c['shoe_size'] ?? '') ?>"></div>

        <?php if ($has_neck): ?>
          <div class="col-6 col-md-2"><label class="form-label">Neck</label><input class="form-control" name="neck" value="<?= h($c['neck'] ?? '') ?>"></div>
        <?php endif; ?>
        <?php if ($has_height): ?>
          <div class="col-6 col-md-2"><label class="form-label">Height</label><input class="form-control" name="height" value="<?= h($c['height'] ?? '') ?>"></div>
        <?php endif; ?>

        <?php if ($photo_col): ?>
          <div class="col-12">
            <label class="form-label">Profile Photo</label>
            <input class="form-control" type="file" name="profile_photo" accept="image/png,image/jpeg,image/webp">
            <div class="form-text">Optional. Stored in <code>/public/uploads/cadets</code>.</div>
          </div>
        <?php endif; ?>

        <div class="col-12">
          <label class="form-label">Notes</label>
          <textarea class="form-control" name="notes" rows="3"><?= h($c['notes'] ?? '') ?></textarea>
        </div>

        <div class="col-12 d-flex gap-2">
          <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Save</button>
          <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/cadets/view.php?id=<?= (int)$id ?>">Cancel</a>
        </div>

      </form>

      <?php if (!$has_neck || !$has_height || !$has_gender): ?>
        <hr>
        <div class="text-muted small">
          <strong>Note:</strong> If you don’t see Neck/Height/Gender fields here, those columns don’t exist in your <code>cadets</code> table yet.
          Example SQL:
          <code class="d-block mt-2">ALTER TABLE cadets ADD COLUMN neck DECIMAL(5,1) NULL, ADD COLUMN height DECIMAL(5,1) NULL, ADD COLUMN gender VARCHAR(10) NULL;</code>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once $APP_ROOT . '/public/_layout_footer.php';
