<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
define('MOVEWELL_ADMIN', true);
require __DIR__ . '/_layout.php';

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $now = time();
    $_SESSION['login_attempts'] = array_filter($_SESSION['login_attempts'] ?? [], fn($t) => $t > $now - 900);

    if (!csrf_valid()) {
        $error = 'Your session expired. Please try again.';
    } elseif (count($_SESSION['login_attempts']) >= 8) {
        $error = 'Too many attempts. Please wait 15 minutes and try again.';
    } elseif (!($pdo = db())) {
        $error = 'The database is not reachable. Check includes/config.php.';
    } else {
        $_SESSION['login_attempts'][] = $now;
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin' AND is_active = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify((string)($_POST['password'] ?? ''), $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int)$user['id'], 'email' => $user['email'], 'role' => $user['role'], 'name' => $user['first_name']];
            $_SESSION['login_attempts'] = [];
            $pdo->prepare('UPDATE users SET last_login_at = ? WHERE id = ?')->execute([date('Y-m-d H:i:s'), $user['id']]);
            header('Location: index.php');
            exit;
        }
        $error = 'That email and password don\'t match an admin account.';
    }
}

admin_header('Log in'); ?>
<div class="login box">
  <h1>Admin log in</h1>
  <?php if ($error): ?><div class="notice err"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label for="email">Email</label>
    <input id="email" name="email" type="email" required autocomplete="username" value="<?= e($_POST['email'] ?? '') ?>">
    <label for="password">Password</label>
    <input id="password" name="password" type="password" required autocomplete="current-password">
    <p><button type="submit" class="btn">Log in</button></p>
  </form>
</div>
<?php admin_footer();
