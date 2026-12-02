<?php
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
require_api_admin($pdo, true);

$requestId = (int) ($_POST['request_id'] ?? 0);
$status    = $_POST['status'] ?? '';

if (!in_array($status, ['Pending', 'Approved', 'Declined'], true)) {
    json_error(400, 'Invalid status');
}

$stmt = $pdo->prepare('UPDATE GameRequests SET status = ? WHERE request_id = ?');
$stmt->execute([$status, $requestId]);

echo json_encode(['ok' => true]);