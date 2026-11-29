<?php
// Shared header/footer for admin pages. Not meant to be opened directly.
if (!defined('MOVEWELL_ADMIN')) {
    http_response_code(404);
    exit;
}

function admin_header(string $title): void
{
    $u = current_user(); ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e($title) ?> · Movewell admin</title>
<link rel="icon" type="image/svg+xml" href="../favicon.svg">
<link rel="stylesheet" href="admin.css">
</head>
<body>
<header class="bar">
  <strong>Movewell admin</strong>
  <?php if ($u): ?>
  <nav>
    <a href="index.php">Subscribers</a>
    <a href="workshops.php">Workshops</a>
    <a href="../index.php">View site</a>
    <form action="logout.php" method="post" style="display:inline"><?= csrf_field() ?><button type="submit" class="link">Log out</button></form>
  </nav>
  <?php endif; ?>
</header>
<main>
<?php }

function admin_footer(): void
{ ?>
</main>
</body>
</html>
<?php }
