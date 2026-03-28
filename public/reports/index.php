<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php'; // ✅ this line ensures require_login() exists
require_once __DIR__ . '/../../includes/auth.php';
require_login();

include __DIR__ . '/../_layout_header.php';
?>


<div class="container">
  <h1>Reports</h1>
  <div class="card">
    <a href="<?= BASE_URL ?>/reports/cadet_list.php" class="btn">Print Cadet List</a>
    <a href="<?= BASE_URL ?>/reports/stock.php" class="btn">Print Stock Report</a>
    <a href="<?= BASE_URL ?>/reports/cadet_issue.php" class="btn">Print Issue Summary</a>
    <a href="<?= BASE_URL ?>/reports/ordering.php" class="btn">Uniform Ordering Report</a>
    <p style="margin-top:10px;color:#6b7a90;">Tip: Use your browser’s “Print” → “Save as PDF”.</p>
  </div>
</div>

<?php include __DIR__ . '/../_layout_footer.php'; ?>
