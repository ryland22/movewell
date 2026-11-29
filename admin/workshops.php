<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
define('MOVEWELL_ADMIN', true);
require __DIR__ . '/_layout.php';
require_admin();

$pdo = db();
$notice = null;
$error = null;
$editing = null;

function workshop_from_post(): array
{
    $price = trim((string)($_POST['price'] ?? ''));
    return [
        'title'        => trim((string)($_POST['title'] ?? '')),
        'summary'      => trim((string)($_POST['summary'] ?? '')) ?: null,
        'starts_at'    => str_replace('T', ' ', (string)($_POST['starts_at'] ?? '')),
        'location'     => trim((string)($_POST['location'] ?? '')) ?: null,
        'price_cents'  => $price === '' ? null : (int)round((float)$price * 100),
        'capacity'     => ($_POST['capacity'] ?? '') === '' ? null : (int)$_POST['capacity'],
        'booking_url'  => trim((string)($_POST['booking_url'] ?? '')) ?: null,
        'is_published' => isset($_POST['is_published']) ? 1 : 0,
    ];
}

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $error = 'Your session expired. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';
        $id = (int)($_POST['id'] ?? 0);
        if ($action === 'delete' && $id) {
            $pdo->prepare('DELETE FROM workshops WHERE id = ?')->execute([$id]);
            $notice = 'Workshop deleted.';
        } elseif ($action === 'save') {
            $w = workshop_from_post();
            if ($w['title'] === '' || strtotime($w['starts_at']) === false) {
                $error = 'Please give the workshop a title and a date.';
                $editing = $w + ['id' => $id];
            } elseif ($w['booking_url'] && !filter_var($w['booking_url'], FILTER_VALIDATE_URL)) {
                $error = 'The booking link must be a full web address starting with https://';
                $editing = $w + ['id' => $id];
            } else {
                $w['starts_at'] = date('Y-m-d H:i:s', strtotime($w['starts_at']));
                if ($id) {
                    $sql = 'UPDATE workshops SET title=?, summary=?, starts_at=?, location=?, price_cents=?, capacity=?, booking_url=?, is_published=? WHERE id=?';
                    $pdo->prepare($sql)->execute([...array_values($w), $id]);
                    $notice = 'Workshop updated.';
                } else {
                    $sql = 'INSERT INTO workshops (title, summary, starts_at, location, price_cents, capacity, booking_url, is_published) VALUES (?,?,?,?,?,?,?,?)';
                    $pdo->prepare($sql)->execute(array_values($w));
                    $notice = 'Workshop added.';
                }
            }
        }
    }
}

if ($pdo && !$editing && isset($_GET['edit'])) {
    $q = $pdo->prepare('SELECT * FROM workshops WHERE id = ?');
    $q->execute([(int)$_GET['edit']]);
    $editing = $q->fetch() ?: null;
}

$list = $pdo ? $pdo->query('SELECT * FROM workshops ORDER BY starts_at DESC')->fetchAll() : [];
$f = $editing ?? ['id' => 0, 'title' => '', 'summary' => '', 'starts_at' => '', 'location' => '', 'price_cents' => null, 'capacity' => null, 'booking_url' => '', 'is_published' => 1];
$now = time();

admin_header('Workshops'); ?>
<h1>Workshops</h1>
<?php if (!$pdo): ?><div class="notice err">The database is not reachable. Check includes/config.php.</div><?php endif; ?>
<?php if ($notice): ?><div class="notice"><?= e($notice) ?></div><?php endif; ?>
<?php if ($error): ?><div class="notice err"><?= e($error) ?></div><?php endif; ?>

<div class="box">
  <h2 style="margin-top:0"><?= $f['id'] ? 'Edit workshop' : 'Add a workshop' ?></h2>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
    <div class="grid">
      <div><label for="title">Title</label><input id="title" name="title" type="text" required value="<?= e($f['title']) ?>"></div>
      <div><label for="starts_at">Date and time</label><input id="starts_at" name="starts_at" type="datetime-local" required value="<?= $f['starts_at'] ? e(date('Y-m-d\TH:i', strtotime($f['starts_at']))) : '' ?>"></div>
      <div><label for="location">Location</label><input id="location" name="location" type="text" value="<?= e($f['location']) ?>"></div>
      <div><label for="price">Price (USD)</label><input id="price" name="price" type="number" min="0" step="0.01" value="<?= $f['price_cents'] !== null ? e(number_format($f['price_cents'] / 100, 2, '.', '')) : '' ?>"></div>
      <div><label for="capacity">Spots</label><input id="capacity" name="capacity" type="number" min="0" value="<?= e($f['capacity'] !== null ? (string)$f['capacity'] : '') ?>"></div>
      <div><label for="booking_url">Booking link (optional)</label><input id="booking_url" name="booking_url" type="url" placeholder="https://" value="<?= e($f['booking_url']) ?>"></div>
    </div>
    <label for="summary">Short description</label>
    <textarea id="summary" name="summary" rows="2"><?= e($f['summary']) ?></textarea>
    <label style="font-weight:500"><input type="checkbox" name="is_published" value="1"<?= $f['is_published'] ? ' checked' : '' ?>> Show on the website</label>
    <p><button class="btn" type="submit"><?= $f['id'] ? 'Save changes' : 'Add workshop' ?></button>
    <?php if ($f['id']): ?> <a href="workshops.php">Cancel</a><?php endif; ?></p>
  </form>
</div>

<div class="table-wrap">
<table>
  <thead><tr><th>Date</th><th>Title</th><th>Location</th><th>Price</th><th>Shown</th><th></th></tr></thead>
  <tbody>
  <?php if (!$list): ?><tr><td colspan="6">No workshops yet. Add one above and it appears on the homepage.</td></tr><?php endif; ?>
  <?php foreach ($list as $w): $t = strtotime($w['starts_at']); ?>
    <tr>
      <td><?= e(date('M j, Y g:i a', $t)) ?><?= $t < $now ? ' <span class="pill off">Past</span>' : '' ?></td>
      <td><?= e($w['title']) ?></td>
      <td><?= e($w['location']) ?></td>
      <td><?= e(money($w['price_cents'] !== null ? (int)$w['price_cents'] : null)) ?></td>
      <td><?= $w['is_published'] ? 'Yes' : 'No' ?></td>
      <td>
        <a class="btn small secondary" href="?edit=<?= (int)$w['id'] ?>">Edit</a>
        <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$w['id'] ?>"><button class="btn small danger" name="action" value="delete" onclick="return confirm('Delete this workshop?')">Delete</button></form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php admin_footer();
