<?php
// Include this file into your existing dashboard.php where you want the card to appear.
?>
<div class="row" style="margin-top:12px;">
  <div class="card">
    <h3>Reports & Ordering</h3>
    <div class="sub">Access uniform and stock reports</div>
    <a class="btn" href="<?= BASE_URL ?>/reports/ordering.php" style="margin-top:8px;">Uniform Ordering Report</a>
    <a class="btn secondary" href="<?= BASE_URL ?>/reports/stock.php" style="margin-top:8px;">Stock Report</a>
    <a class="btn secondary" href="<?= BASE_URL ?>/reports/cadet_issue.php" style="margin-top:8px;">Cadet Issue Report</a>
  </div>
</div>
