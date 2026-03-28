<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/db.php';
require_login();

// Page title (optional)
$page_title = "Import Cadets (CSV)";

include __DIR__ . '/../_layout_header.php';
?>

<h1>Import Cadets (CSV)</h1>

<div class="card" style="max-width: 800px;">
  <div class="card-body">
    <p class="text-muted">Upload a CSV file to add multiple cadets at once. Duplicate names or emails will be skipped automatically.</p>

    <?php include __DIR__ . '/../../includes/flash.php'; ?>

    <form action="import_process.php" method="post" enctype="multipart/form-data">
      <div class="mb-3">
        <label for="csv_file" class="form-label fw-bold">Select CSV File</label>
        <input type="file" name="csv_file" id="csv_file" class="form-control" accept=".csv" required>
      </div>
      <div class="d-flex justify-content-between mt-3">
        <a href="index.php" class="btn btn-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary">Upload & Import</button>
      </div>
    </form>
  </div>
</div>

<script>
// Fade flash messages after 5 seconds
setTimeout(() => {
    document.querySelectorAll('.alert').forEach(alert => {
        alert.style.transition = 'opacity 0.5s ease';
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 500);
    });
}, 5000);
</script>

<?php include __DIR__ . '/../_layout_footer.php'; ?>

