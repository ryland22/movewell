<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pdo = db();
if (!$pdo) {
    http_response_code(503);
    exit('Database not reachable.');
}

$where = [];
$params = [];
$search = trim((string)($_GET['q'] ?? ''));
if ($search !== '') {
    $where[] = '(email LIKE ? OR first_name LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if (in_array($_GET['status'] ?? '', ['subscribed', 'unsubscribed'], true)) {
    $where[] = 'status = ?';
    $params[] = $_GET['status'];
}
$sql = 'SELECT email, first_name, status, source, created_at FROM subscribers'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY created_at';
$q = $pdo->prepare($sql);
$q->execute($params);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="movewell-subscribers-' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['email', 'first_name', 'status', 'source', 'joined']);
while ($row = $q->fetch()) {
    // Stop spreadsheet apps from treating a value as a formula.
    $row = array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $row);
    fputcsv($out, array_values($row));
}
fclose($out);
