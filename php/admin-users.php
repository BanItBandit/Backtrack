<?php
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
require_api_admin($pdo);

$q    = trim($_GET['q'] ?? '');
$role = $_GET['role'] ?? '';

$sql = 'SELECT user_id, username, display_name, email, is_admin
        FROM Users
        WHERE 1 = 1';
$params = [];

if ($q !== '') {
    $sql .= ' AND (username LIKE ? OR email LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($role === 'admin') {
    $sql .= ' AND is_admin = 1';
} elseif ($role === 'user') {
    $sql .= ' AND is_admin = 0';
}

$sql .= ' ORDER BY is_admin DESC, username LIMIT 200';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

foreach ($users as &$u) {
    $u['is_you'] = (int) $u['user_id'] === (int) $_SESSION['user_id'];
}
unset($u);

echo json_encode($users);