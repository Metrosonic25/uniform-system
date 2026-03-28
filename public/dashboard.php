<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';
require_login();

$totCadets = (int)($pdo->query("SELECT COUNT(*) c FROM cadets")->fetch()['c'] ?? 0);
$stockLines = (int)($pdo->query("SELECT COUNT(*) c FROM items")->fetch()['c'] ?? 0);
$totalUnits = (int)($pdo->query("SELECT COALESCE(SUM(stock_qty),0) c FROM items")->fetch()['c'] ?? 0);
$activeIssues = (int)($pdo->query("SELECT COUNT(*) c FROM issues WHERE returned_at IS NULL")->fetch()['c'] ?? 0);
$pendingRequests = (int)($pdo->query("SELECT COUNT(*) c FROM requests WHERE status='pending'")->fetch()['c'] ?? 0);
$lowStock = (int)($pdo->query("SELECT COUNT(*) c FROM items WHERE stock_qty <= 5")->fetch()['c'] ?? 0);

$recentRequests = $pdo->query("SELECT r.*, c.name AS cadet_name FROM requests r JOIN cadets c ON c.id = r.cadet_id ORDER BY r.created_at DESC LIMIT 5")->fetchAll();
$lowStockRows = $pdo->query("SELECT name, size, stock_qty FROM items ORDER BY stock_qty ASC, name ASC LIMIT 5")->fetchAll();

include __DIR__ . '/_layout_header.php';
?>
<div class="dashboard-hero">
  <div class="dashboard-hero-text">
    <h1 class="page-title">Dashboard</h1>
    <div class="sub">A cleaner overview of cadets, stock, requests, and issued uniform items without changing your current layout structure.</div>
  </div>
  <div class="metric-pill">Live system overview</div>
</div>

<div class="dashboard-stats">
  <div class="stat-card">
    <div class="stat-label">Cadets</div>
    <div class="stat-value"><?= $totCadets ?></div>
    <div class="stat-meta">Registered cadets in the system</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Stock Units</div>
    <div class="stat-value"><?= $totalUnits ?></div>
    <div class="stat-meta"><?= $stockLines ?> stock lines available</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Issued Items</div>
    <div class="stat-value"><?= $activeIssues ?></div>
    <div class="stat-meta">Currently on loan to cadets</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Pending Requests</div>
    <div class="stat-value"><?= $pendingRequests ?></div>
    <div class="stat-meta"><?= $lowStock ?> low stock item<?= $lowStock === 1 ? '' : 's' ?> to review</div>
  </div>
</div>

<div class="dashboard-panels">
  <div>
    <div class="card">
      <div class="panel-title">
        <h3>Recent Uniform Requests</h3>
        <a class="btn secondary" href="<?= BASE_URL ?>/requests/list.php">View All</a>
      </div>
      <?php if ($recentRequests): ?>
      <table class="table">
        <tr><th>Date</th><th>Cadet</th><th>Item</th><th>Qty</th><th>Status</th></tr>
        <?php foreach($recentRequests as $r): ?>
        <tr>
          <td><?= h(date('d M Y', strtotime($r['created_at']))) ?></td>
          <td><a href="<?= BASE_URL ?>/cadets/view.php?id=<?= (int)$r['cadet_id'] ?>"><?= h($r['cadet_name']) ?></a></td>
          <td><?= h(trim($r['item_name'] . (!empty($r['size']) ? ' - ' . $r['size'] : ''))) ?></td>
          <td><?= (int)$r['qty'] ?></td>
          <td><span class="badge <?= h($r['status']) ?>"><?= h(ucfirst($r['status'])) ?></span></td>
        </tr>
        <?php endforeach; ?>
      </table>
      <?php else: ?>
      <div class="empty-state">No requests have been submitted yet.</div>
      <?php endif; ?>
    </div>

    <div class="card">
      <div class="panel-title">
        <h3>Quick Actions</h3>
      </div>
      <div class="sub">Jump into the most common tasks from the dashboard.</div>
      <div class="quick-actions">
        <a class="btn" href="<?= BASE_URL ?>/cadets/list.php">Manage Cadets</a>
        <a class="btn secondary" href="<?= BASE_URL ?>/items/list.php">Manage Stock</a>
        <a class="btn secondary" href="<?= BASE_URL ?>/issues/add.php">Issue Uniform</a>
        <a class="btn secondary" href="<?= BASE_URL ?>/request_form.php">Open Public Form</a>
      </div>
    </div>
  </div>

  <div>
    <div class="card">
      <div class="panel-title">
        <h3>Low Stock Watch</h3>
        <a class="btn secondary" href="<?= BASE_URL ?>/items/list.php">Open Stock</a>
      </div>
      <?php if ($lowStockRows): ?>
      <ul class="list-clean">
        <?php foreach($lowStockRows as $item): ?>
        <li>
          <div>
            <strong><?= h($item['name']) ?></strong>
            <div class="sub">Size: <?= h($item['size'] ?: 'N/A') ?></div>
          </div>
          <div class="metric-pill"><?= (int)$item['stock_qty'] ?> left</div>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php else: ?>
      <div class="empty-state">No stock records found yet.</div>
      <?php endif; ?>
    </div>

    <div class="card">
      <div class="panel-title">
        <h3>System Summary</h3>
      </div>
      <ul class="list-clean">
        <li><span>Cadet records</span><strong><?= $totCadets ?></strong></li>
        <li><span>Stock lines</span><strong><?= $stockLines ?></strong></li>
        <li><span>Units on hand</span><strong><?= $totalUnits ?></strong></li>
        <li><span>Issued and active</span><strong><?= $activeIssues ?></strong></li>
        <li><span>Requests awaiting action</span><strong><?= $pendingRequests ?></strong></li>
      </ul>
    </div>
  </div>
</div>
<?php include __DIR__ . '/_layout_footer.php'; ?>
