<?php
declare(strict_types=1);
// Creates (or resets the password of) an admin account.
// Run from a terminal:  php install/create_admin.php you@example.com "Your Name"
// You'll be asked for the password, so it never appears in your shell history.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../includes/bootstrap.php';

$email = strtolower(trim($argv[1] ?? ''));
$name = $argv[2] ?? null;
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php install/create_admin.php you@example.com \"First name\"\n");
    exit(1);
}

$password = getenv('MOVEWELL_ADMIN_PASSWORD') ?: '';
if ($password === '') {
    // Hide typing when the host allows it. Many shared hosts disable shell_exec,
    // so check first instead of crashing.
    $disabled = array_map('trim', explode(',', (string)ini_get('disable_functions')));
    $canHide = DIRECTORY_SEPARATOR === '/' && function_exists('shell_exec') && !in_array('shell_exec', $disabled, true);
    echo $canHide ? 'Password (min 10 characters): ' : 'Password (min 10 characters, will be visible as you type): ';
    if ($canHide) { @shell_exec('stty -echo'); }
    $password = trim((string)fgets(STDIN));
    if ($canHide) { @shell_exec('stty echo'); }
    echo "\n";
}
if (strlen($password) < 10) {
    fwrite(STDERR, "Password must be at least 10 characters.\n");
    exit(1);
}

$pdo = db();
if (!$pdo) {
    fwrite(STDERR, "Could not connect to the database. Check includes/config.php.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$q = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$q->execute([$email]);
if ($id = $q->fetchColumn()) {
    $pdo->prepare("UPDATE users SET password_hash = ?, role = 'admin', is_active = 1 WHERE id = ?")->execute([$hash, $id]);
    echo "Updated admin $email\n";
} else {
    $pdo->prepare("INSERT INTO users (email, password_hash, first_name, role) VALUES (?, ?, ?, 'admin')")->execute([$email, $hash, $name]);
    echo "Created admin $email\n";
}
