<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../config.php';

$msg = $err = '';

// Fetch items for dropdown
$items = $pdo->query("SELECT id, name, size FROM items ORDER BY name, size")->fetchAll(PDO::FETCH_ASSOC);

// Save mapping
if (is_post()) {
    $measurement  = sanitize($_POST['measurement'] ?? '');
    $range_min    = (int)($_POST['range_min'] ?? 0);
    $range_max    = (int)($_POST['range_max'] ?? 0);
    $item_id      = (int)($_POST['item_id'] ?? 0);
    $size_label   = trim(sanitize($_POST['size_label'] ?? '')); // ✅ always string

    if (!$measurement || !$range_min || !$range_max || !$item_id) {
        $err = "All required fields must be filled.";
    } else {
        $itemStmt = $pdo->prepare("SELECT name FROM items WHERE id = ?");
        $itemStmt->execute([$item_id]);
        $item = $itemStmt->fetch(PDO::FETCH_ASSOC);

        if (!$item) {
            $err = "Invalid item selected.";
        } else {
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
                $size_label,   // ✅ NEVER NULL ('' if blank)
                $item_id
            ]);

            $msg = "Mapping saved successfully.";
        }
    }
}


// Existing mappings
$maps = $pdo->query("
    SELECT measurement, range_min, range_max, uniform_item, size_label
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

    <h1>Uniform Size Map</h1>
    <p class="sub">Map cadet measurements to recommended uniform items and sizes.</p>

    <?php if ($msg): ?>
        <div class="alert success"><?= h($msg) ?></div>
    <?php endif; ?>
    <?php if ($err): ?>
        <div class="alert danger"><?= h($err) ?></div>
    <?php endif; ?>

    <!-- Add Mapping -->
    <div class="card">
        <h3>Add Mapping</h3>

        <form method="post" class="row">
            <div>
                <label>Measurement</label>
                <select name="measurement" required>
                    <option value="">Select…</option>
                    <option value="head">Head</option>
                    <option value="chest">Chest</option>
                    <option value="waist">Waist</option>
                    <option value="inseam">Inseam</option>
                    <option value="shoe_size">Shoe Size</option>
                </select>
            </div>

            <div>
                <label>Range Min</label>
                <input type="number" name="range_min" required>
            </div>

            <div>
                <label>Range Max</label>
                <input type="number" name="range_max" required>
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
                <input name="size_label" placeholder="e.g. 56, L, 80R">
            </div>

            <div style="grid-column:1/-1;margin-top:10px;">
                <button class="btn">Save Mapping</button>
            </div>
        </form>
    </div>

    <!-- Existing mappings -->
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
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($maps as $m): ?>
                        <tr>
                            <td><?= h($m['measurement']) ?></td>
                            <td><?= h($m['range_min']) ?> – <?= h($m['range_max']) ?></td>
                            <td><?= h($m['uniform_item']) ?></td>
                            <td><?= h($m['size_label'] ?: '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

</div>
</body>
</html>
