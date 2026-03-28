<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php'; // ✅ Needed for set_flash() and login
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        set_flash('No file uploaded or file upload error.', 'danger');
        header('Location: import.php');
        exit;
    }

    $file_tmp = $_FILES['csv_file']['tmp_name'];
    $file_name = basename($_FILES['csv_file']['name']);
    $handle = fopen($file_tmp, 'r');

    if (!$handle) {
        set_flash('Failed to open uploaded file.', 'danger');
        header('Location: import.php');
        exit;
    }

    $header = fgetcsv($handle);
    if (!$header) {
        set_flash('CSV appears empty or invalid.', 'danger');
        header('Location: import.php');
        exit;
    }

    // Normalize headers (make lowercase and remove spaces)
    $normalized = array_map(function ($h) {
        return strtolower(trim(str_replace(' ', '_', $h)));
    }, $header);

    // Identify useful columns
    $index = [
        'cadet_id'    => array_search('cadet_id', $normalized),
        'rank'        => array_search('rank', $normalized),
        'name'        => array_search('name', $normalized),
        'family_name' => array_search('family_name', $normalized),
    ];

    $added = 0;
    $skipped = 0;

    while (($row = fgetcsv($handle)) !== false) {
        // Build merged full name
        $first = isset($index['name']) ? trim($row[$index['name']] ?? '') : '';
        $last  = isset($index['family_name']) ? trim($row[$index['family_name']] ?? '') : '';
        $full_name = trim($first . ' ' . $last);

        $cadet_id = isset($index['cadet_id']) ? trim($row[$index['cadet_id']] ?? '') : '';
        $rank     = isset($index['rank']) ? trim($row[$index['rank']] ?? '') : '';

        // Skip empty rows
        if ($cadet_id === '' && $full_name === '') continue;

        // Check duplicates by cadet_id
        $exists = $pdo->prepare("SELECT id FROM cadets WHERE cadet_id = ?");
        $exists->execute([$cadet_id]);
        if ($exists->fetch()) {
            $skipped++;
            continue;
        }

        // Insert new cadet
        $insert = $pdo->prepare("INSERT INTO cadets (cadet_id, rank, name) VALUES (?, ?, ?)");
        $insert->execute([$cadet_id, $rank, $full_name]);
        $added++;
    }

    fclose($handle);

    set_flash("Import complete from <strong>{$file_name}</strong> — {$added} added, {$skipped} skipped (duplicates).", 'success');
    header('Location: import.php');
    exit;
}
?>
