<?php
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';
require_api_admin($pdo);

$q        = trim($_GET['q'] ?? '');
$category = $_GET['category'] ?? '';

$sql = 'SELECT t.tag_id, t.tag_name, t.category, COUNT(a.game_id) AS games
        FROM Tags t
        LEFT JOIN GameTagAssignments a ON a.tag_id = t.tag_id
        WHERE 1 = 1';
$params = [];

if ($q !== '') {
    $sql .= ' AND t.tag_name LIKE ?';
    $params[] = '%' . $q . '%';
}
if (in_array($category, TAG_CATEGORIES, true)) {
    $sql .= ' AND t.category = ?';
    $params[] = $category;
}

$sql .= ' GROUP BY t.tag_id ORDER BY t.category, t.tag_name';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

echo json_encode($stmt->fetchAll());