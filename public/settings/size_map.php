<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../config.php';

$msg = $err = '';
$editMap = null;

// Fetch items
$items = $pdo->query("
    SELECT id, name, size 
    FROM items 
    ORDER BY name, size
")->fetchAll(PDO::FETCH_ASSOC);

/* ===============================
   DELETE
=================================*/
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM size_map WHERE id = ?")->execute([$id]);
    $msg = "Mapping deleted.";
}

/* ===============================
   LOAD EDIT
=================================*/
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM size_map WHERE id = ?");
    $stmt->execute([$id]);
    $editMap = $stmt->fetch(PDO::FETCH_ASSOC);
}

/* ===============================
   SAVE (INSERT OR UPDATE)
=================================*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id           = (int)($_POST['id'] ?? 0);
    $measurement  = trim($_POST['measurement'] ?? '');
    $range_min    = (int)($_POST['range_min'] ?? 0);
    $range_max    = (int)($_POST['range_max'] ?? 0);
    $item_id      = (int)($_POST['item_id'] ?? 0);
    $size_label   = trim($_POST['size_label'] ?? '');

    if (!$measurement || !$range_min || !$range_max || !$item_id) {
        $err = "All required fields must be filled.";
    } else {

        $itemStmt = $pdo->prepare("SELECT name FROM items WHERE id = ?");
        $itemStmt->execute([$item_id]);
        $item = $itemStmt->fetch(PDO::FETCH_ASSOC);

        if (!$item) {
            $err = "Invalid item selected.";
        } else {

            if ($id > 0) {
                // UPDATE
                $stmt = $pdo->prepare("
                    UPDATE size_map 
                    SET measurement=?, range_min=?, range_max=?, 
                        uniform_item=?, size_label=?, item_id=?
                    WHERE id=?
                ");
                $stmt->execute([
                    $measurement,
                    $range_min,
                    $range_max,
                    $item['name'],
                    $size_label,
                    $item_id,
                    $id
                ]);
                $msg = "Mapping updated successfully.";
            } else {
                // INSERT
                $stmt = $pdo->prepare("
                    INSERT INTO size_map
                    (measurement, range_min, range_max, uniform_item, size_label, item_id)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $measurement,
                    $range_min,
                    $range_max,
                    $item['name'],
                    $size_label,
                    $item_id
                ]);
                $msg = "Mapping saved successfully.";
            }
        }
    }
}

/* ===============================
   LOAD ALL MAPPINGS
=================================*/
$maps = $pdo->query("
    SELECT id, measurement, range_min, range_max, uniform_item, size_label
    FROM size_map
    ORDER BY measurement, range_min
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Uniform Size Map</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/style.css">
</head>
<body>

<div class="container">

<h1>Uniform Size Mapping</h1>
<p class="sub">Map cadet measurements to uniform items.</p>

<?php if ($msg): ?>
<div class="alert success"><?= h($msg) ?></div>
<?php endif; ?>

<?php if ($err): ?>
<div class="alert danger"><?= h($err) ?></div>
<?php endif; ?>

<!-- ADD / EDIT FORM -->
<div class="card">
<h3><?= $editMap ? 'Edit Mapping' : 'Add Mapping' ?></h3>

<form method="post" class="row">

<?php if ($editMap): ?>
<input type="hidden" name="id" value="<?= (int)$editMap['id'] ?>">
<?php endif; ?>

<div>
<label>Measurement</label>
<select name="measurement" required>
<option value="">Select…</option>
<?php
$measurements = ['head','chest','waist','inseam','shoe_size'];
foreach ($measurements as $m):
?>
<option value="<?= $m ?>" 
<?= ($editMap && $editMap['measurement']===$m) ? 'selected' : '' ?>>
<?= ucfirst(str_replace('_',' ',$m)) ?>
</option>
<?php endforeach; ?>
</select>
</div>

<div>
<label>Range Min</label>
<input type="number" name="range_min" required
value="<?= $editMap['range_min'] ?? '' ?>">
</div>

<div>
<label>Range Max</label>
<input type="number" name="range_max" required
value="<?= $editMap['range_max'] ?? '' ?>">
</div>

<div>
<label>Item</label>
<select name="item_id" required>
<option value="">Select Item…</option>
<?php foreach ($items as $i): ?>
<option value="<?= $i['id'] ?>">
<?= h($i['name']) ?><?= $i['size'] ? ' — '.$i['size'] : '' ?>
</option>
<?php endforeach; ?>
</select>
</div>

<div>
<label>Size Override (optional)</label>
<input name="size_label"
value="<?= $editMap['size_label'] ?? '' ?>"
placeholder="e.g. 56, L, 80R">
</div>

<div style="grid-column:1/-1;margin-top:10px;">
<button class="btn"><?= $editMap ? 'Update Mapping' : 'Save Mapping' ?></button>
</div>

</form>
</div>

<!-- EXISTING -->
<div class="card">
<h3>Existing Mappings</h3>

<?php if (!$maps): ?>
<div class="sub">No mappings yet.</div>
<?php else: ?>
<table class="table">
<thead>
<tr>
<th>Measurement</th>
<th>Range</th>
<th>Item</th>
<th>Size</th>
<th style="width:150px;">Actions</th>
</tr>
</thead>
<tbody>
<?php foreach ($maps as $m): ?>
<tr>
<td><?= h($m['measurement']) ?></td>
<td><?= h($m['range_min']) ?> – <?= h($m['range_max']) ?></td>
<td><?= h($m['uniform_item']) ?></td>
<td><?= h($m['size_label'] ?: '—') ?></td>
<td>
<a class="btn small" href="?edit=<?= $m['id'] ?>">Edit</a>
<a class="btn small danger" 
   href="?delete=<?= $m['id'] ?>" 
   onclick="return confirm('Delete this mapping?');">
Delete
</a>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>

</div>

</div>
</body>
</html>

