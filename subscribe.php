<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

// Handles newsletter signups from the homepage forms.

function respond(bool $ok, string $message, int $status = 200): void
{
    if (is_ajax()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'message' => $message]);
    } else {
        $_SESSION['flash'] = ['ok' => $ok, 'message' => $message];
        header('Location: index.php#join');
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

if (!csrf_valid()) {
    respond(false, 'Your session expired. Please refresh the page and try again.', 400);
}

// Bots fill in the hidden "website" field; people never see it.
if (!empty($_POST['website'])) {
    respond(true, "Thank you! You're on the list.");
}

$email = strtolower(trim((string)($_POST['email'] ?? '')));
$firstName = trim((string)($_POST['first_name'] ?? ''));
$firstName = $firstName === '' ? null : mb_substr($firstName, 0, 100);

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
    respond(false, 'Please enter a valid email address.', 422);
}

// Simple rate limit: 5 signups per session per 10 minutes.
$now = time();
$_SESSION['signups'] = array_filter($_SESSION['signups'] ?? [], fn($t) => $t > $now - 600);
if (count($_SESSION['signups']) >= 5) {
    respond(false, 'Too many attempts. Please try again in a few minutes.', 429);
}
$_SESSION['signups'][] = $now;

$pdo = db();
if (!$pdo) {
    respond(false, 'Sorry, signups are temporarily unavailable. Please try again soon.', 503);
}

try {
    $existing = $pdo->prepare('SELECT id, status FROM subscribers WHERE email = ?');
    $existing->execute([$email]);
    $row = $existing->fetch();

    if ($row) {
        if ($row['status'] !== 'subscribed') {
            $pdo->prepare("UPDATE subscribers SET status = 'subscribed', first_name = COALESCE(?, first_name) WHERE id = ?")
                ->execute([$firstName, $row['id']]);
            notify_signup($email, $firstName, 'resubscribed');
            respond(true, "Welcome back! You're subscribed again.");
        }
        respond(true, "You're already on the list. Thank you!");
    }

    $pdo->prepare('INSERT INTO subscribers (email, first_name, source, ip_address) VALUES (?, ?, ?, ?)')
        ->execute([$email, $firstName, 'website', $_SERVER['REMOTE_ADDR'] ?? null]);
    notify_signup($email, $firstName);
    respond(true, "Thank you! You're on the list. Look out for Nicole's first note.");
} catch (PDOException $e) {
    error_log('Subscribe failed: ' . $e->getMessage());
    respond(false, 'Sorry, something went wrong. Please try again in a moment.', 500);
}
