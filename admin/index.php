<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
define('MOVEWELL_ADMIN', true);
require __DIR__ . '/_layout.php';
require_admin();

$pdo = db();
$notice = null;

// Toggle a subscriber's status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid() && $pdo) {
    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'unsubscribe') {
        $pdo->prepare("UPDATE subscribers SET status = 'unsubscribed' WHERE id = ?")->execute([$id]);
        $notice = 'Subscriber marked as unsubscribed.';
    } elseif ($action === 'resubscribe') {
        $pdo->prepare("UPDATE subscribers SET status = 'subscribed' WHERE id = ?")->execute([$id]);
        $notice = 'Subscriber marked as subscribed.';
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM subscribers WHERE id = ?')->execute([$id]);
        $notice = 'Subscriber deleted.';
    }
}

$search = trim((string)($_GET['q'] ?? ''));
$status = in_array($_GET['status'] ?? '', ['subscribed', 'unsubscribed'], true) ? $_GET['status'] : '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;

$rows = [];
$total = 0;
$counts = ['subscribed' => 0, 'unsubscribed' => 0, 'week' => 0];

if ($pdo) {
    $where = [];
    $params = [];
    if ($search !== '') {
        $where[] = '(email LIKE ? OR first_name LIKE ?)';
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    if ($status !== '') {
        $where[] = 'status = ?';
        $params[] = $status;
    }
    $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $c = $pdo->prepare("SELECT COUNT(*) FROM subscribers $sqlWhere");
    $c->execute($params);
    $total = (int)$c->fetchColumn();

    $offset = ($page - 1) * $perPage;
    $q = $pdo->prepare("SELECT * FROM subscribers $sqlWhere ORDER BY created_at DESC, id DESC LIMIT $perPage OFFSET $offset");
    $q->execute($params);
    $rows = $q->fetchAll();

    foreach ($pdo->query('SELECT status, COUNT(*) AS n FROM subscribers GROUP BY status') as $r) {
        $counts[$r['status']] = (int)$r['n'];
    }
    $w = $pdo->prepare('SELECT COUNT(*) FROM subscribers WHERE created_at >= ?');
    $w->execute([date('Y-m-d H:i:s', strtotime('-7 days'))]);
    $counts['week'] = (int)$w->fetchColumn();
}

$pages = max(1, (int)ceil($total / $perPage));
$qs = fn(array $extra) => http_build_query(array_merge(['q' => $search, 'status' => $status], $extra));

admin_header('Subscribers'); ?>
<h1>Newsletter subscribers</h1>
<?php if (!$pdo): ?><div class="notice err">The database is not reachable. Check includes/config.php.</div><?php endif; ?>
<?php if ($notice): ?><div class="notice"><?= e($notice) ?></div><?php endif; ?>

<div class="stats">
  <div class="stat"><b><?= $counts['subscribed'] ?></b>Subscribed</div>
  <div class="stat"><b><?= $counts['week'] ?></b>New this week</div>
  <div class="stat"><b><?= $counts['unsubscribed'] ?></b>Unsubscribed</div>
</div>

<form class="toolbar" method="get">
  <label class="sr-only" for="q">Search</label>
  <input id="q" type="search" name="q" placeholder="Search email or name" value="<?= e($search) ?>">
  <select name="status" aria-label="Status" style="width:auto">
    <option value="">All statuses</option>
    <option value="subscribed"<?= $status === 'subscribed' ? ' selected' : '' ?>>Subscribed</option>
    <option value="unsubscribed"<?= $status === 'unsubscribed' ? ' selected' : '' ?>>Unsubscribed</option>
  </select>
  <button class="btn secondary" type="submit">Filter</button>
  <a class="btn" href="export.php?<?= e($qs([])) ?>">Download CSV</a>
</form>

<div class="table-wrap">
<table>
  <thead><tr><th>Email</th><th>Name</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
  <tbody>
  <?php if (!$rows): ?><tr><td colspan="5">No subscribers yet.</td></tr><?php endif; ?>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= e($r['email']) ?></td>
      <td><?= e($r['first_name']) ?></td>
      <td><span class="pill <?= $r['status'] === 'subscribed' ? 'on' : 'off' ?>"><?= e(ucfirst($r['status'])) ?></span></td>
      <td><?= e(date('M j, Y', strtotime($r['created_at']))) ?></td>
      <td>
        <form method="post" class="inline">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <?php if ($r['status'] === 'subscribed'): ?>
            <button class="btn small secondary" name="action" value="unsubscribe">Unsubscribe</button>
          <?php else: ?>
            <button class="btn small secondary" name="action" value="resubscribe">Resubscribe</button>
          <?php endif; ?>
          <button class="btn small danger" name="action" value="delete" onclick="return confirm('Delete this subscriber permanently?')">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>

<?php if ($pages > 1): ?>
<p>
  <?php if ($page > 1): ?><a href="?<?= e($qs(['page' => $page - 1])) ?>">Previous</a><?php endif; ?>
  Page <?= $page ?> of <?= $pages ?>
  <?php if ($page < $pages): ?><a href="?<?= e($qs(['page' => $page + 1])) ?>">Next</a><?php endif; ?>
</p>
<?php endif; ?>
<?php admin_footer();
