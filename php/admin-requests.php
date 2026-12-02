<?php
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
require_api_admin($pdo);

$q      = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';

$sql = 'SELECT r.request_id, r.requested_title, r.notes, r.status, r.created_at,
               r.platform_id, p.platform_name, u.username
        FROM GameRequests r
        JOIN Platforms p ON p.platform_id = r.platform_id
        JOIN Users u     ON u.user_id = r.user_id
        WHERE 1 = 1';
$params = [];

if ($q !== '') {
    $sql .= ' AND (r.requested_title LIKE ? OR u.username LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if (in_array($status, ['Pending', 'Approved', 'Declined'], true)) {
    $sql .= ' AND r.status = ?';
    $params[] = $status;
}

// Pending first, then newest first.
$sql .= " ORDER BY (r.status = 'Pending') DESC, r.created_at DESC LIMIT 200";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

foreach ($requests as &$r) {
    $r['created'] = date('M j, Y', strtotime($r['created_at']));
}
unset($r);

echo json_encode($requests);