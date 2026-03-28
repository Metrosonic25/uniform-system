<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/db.php';
require_login();

$search = trim($_GET['search'] ?? ($_GET['q'] ?? ''));

/**
 * Fetch cadets (optionally filtered).
 */
function fetch_cadets(PDO $pdo, string $search): array {
    if ($search !== '') {
        $like = '%' . $search . '%';
        $stmt = $pdo->prepare("
            SELECT id, name, email, cadet_id, rank
            FROM cadets
            WHERE name LIKE ?
               OR email LIKE ?
               OR cadet_id LIKE ?
               OR rank LIKE ?
            ORDER BY name ASC
        ");
        $stmt->execute([$like, $like, $like, $like]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    $stmt = $pdo->query("
        SELECT id, name, email, cadet_id, rank
        FROM cadets
        ORDER BY name ASC
    ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

/**
 * AJAX live search endpoint
 * GET ?ajax=1&q=...
 */
if (isset($_GET['ajax'])) {
    $rows = fetch_cadets($pdo, $search);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => true,
        'count' => count($rows),
        'rows' => $rows,
    ]);
    exit;
}

$cadets = fetch_cadets($pdo, $search);

include __DIR__ . '/../_layout_header.php';
?>

<div class="page-title">
  <h1>Cadets</h1>
</div>

<div class="card">
  <div class="card-body">
    <div class="toolbar" style="display:flex;gap:12px;align-items:center;justify-content:space-between;flex-wrap:wrap;">
      <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
        <input id="cadetSearch"
               class="input"
               type="text"
               name="search"
               placeholder="Search cadets..."
               value="<?= h($search) ?>"
               autocomplete="off"
               style="min-width:280px;max-width:420px;width:40vw;">
        <button id="clearSearch" class="btn btn-secondary" type="button" style="<?= $search ? '' : 'display:none;' ?>">Clear</button>
      </div>

      <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
        <a class="btn btn-success" href="<?= BASE_URL ?>/cadets/add.php">+ Add Cadet</a>
      </div>
    </div>

    <div class="table-responsive" style="margin-top:16px;">
      <table class="table">
        <thead>
          <tr>
            <th style="width:35%;">Name</th>
            <th>Email</th>
            <th style="width:120px;">Cadet ID</th>
            <th style="width:140px;">Rank</th>
            <th style="width:160px;">Actions</th>
          </tr>
        </thead>
        <tbody id="cadetTbody">
          <?php if (count($cadets) === 0): ?>
            <tr><td colspan="5" class="muted">No cadets found.</td></tr>
          <?php else: ?>
            <?php foreach ($cadets as $c): ?>
              <tr>
                <td><a href="<?= BASE_URL ?>/cadets/view.php?id=<?= (int)$c['id'] ?>"><?= h($c['name']) ?></a></td>
                <td><?= h($c['email'] ?? '') ?></td>
                <td><?= h($c['cadet_id'] ?? '') ?></td>
                <td><?= h($c['rank'] ?? '') ?></td>
                <td>
                  <a href="<?= BASE_URL ?>/cadets/view.php?id=<?= (int)$c['id'] ?>">View</a> |
                  <a href="<?= BASE_URL ?>/cadets/edit.php?id=<?= (int)$c['id'] ?>">Edit</a> |
                  <a href="<?= BASE_URL ?>/cadets/delete.php?id=<?= (int)$c['id'] ?>" onclick="return confirm('Delete this cadet?');">Delete</a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
(function () {
  const input = document.getElementById('cadetSearch');
  const tbody = document.getElementById('cadetTbody');
  const clearBtn = document.getElementById('clearSearch');

  let t = null;
  let lastQ = input.value || '';

  function esc(s) {
    return String(s ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function rowHtml(r) {
    const id = parseInt(r.id, 10) || 0;
    const name = esc(r.name);
    const email = esc(r.email || '');
    const cadetId = esc(r.cadet_id || '');
    const rank = esc(r.rank || '');
    const base = <?= json_encode(BASE_URL) ?>;

    return `
      <tr>
        <td><a href="${base}/cadets/view.php?id=${id}">${name}</a></td>
        <td>${email}</td>
        <td>${cadetId}</td>
        <td>${rank}</td>
        <td>
          <a href="${base}/cadets/view.php?id=${id}">View</a> |
          <a href="${base}/cadets/edit.php?id=${id}">Edit</a> |
          <a href="${base}/cadets/delete.php?id=${id}" onclick="return confirm('Delete this cadet?');">Delete</a>
        </td>
      </tr>
    `;
  }

  async function runSearch(q) {
    const url = new URL(window.location.href);
    url.searchParams.set('ajax', '1');
    url.searchParams.set('q', q);

    const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
    const data = await res.json();

    // update querystring (so refresh keeps filter)
    const u2 = new URL(window.location.href);
    if (q) u2.searchParams.set('search', q);
    else u2.searchParams.delete('search');
    history.replaceState({}, '', u2.toString());

    clearBtn.style.display = q ? '' : 'none';

    if (!data || !data.ok) {
      tbody.innerHTML = '<tr><td colspan="5" class="muted">Search failed.</td></tr>';
      return;
    }

    if (!data.rows || data.rows.length === 0) {
      tbody.innerHTML = '<tr><td colspan="5" class="muted">No cadets found.</td></tr>';
      return;
    }

    tbody.innerHTML = data.rows.map(rowHtml).join('');
  }

  input.addEventListener('input', function () {
    const q = input.value.trim();
    lastQ = q;
    if (t) clearTimeout(t);
    t = setTimeout(() => runSearch(q), 250);
  });

  clearBtn.addEventListener('click', function () {
    input.value = '';
    input.focus();
    runSearch('');
  });
})();
</script>

<?php include __DIR__ . '/../_layout_footer.php'; ?>
