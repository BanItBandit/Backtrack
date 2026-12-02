<?php
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
require_api_admin($pdo);

$q          = trim($_GET['q'] ?? '');
$platformId = (int) ($_GET['platform'] ?? 0);
$status     = $_GET['status'] ?? '';

$sql = 'SELECT g.game_id, g.game_name, g.platform_id, p.platform_name,
               g.game_description, g.cover_image, g.is_active,
               g.number_players_local_min,  g.number_players_local_max,
               g.number_players_online_min, g.number_players_online_max,
               (SELECT GROUP_CONCAT(a.tag_id)
                FROM GameTagAssignments a
                WHERE a.game_id = g.game_id) AS tag_ids
        FROM Games g
        JOIN Platforms p ON p.platform_id = g.platform_id
        WHERE 1 = 1';
$params = [];

if ($q !== '') {
    $sql .= ' AND g.game_name LIKE ?';
    $params[] = '%' . $q . '%';
}
if ($platformId > 0) {
    $sql .= ' AND g.platform_id = ?';
    $params[] = $platformId;
}
if ($status === 'active') {
    $sql .= ' AND g.is_active = 1';
} elseif ($status === 'inactive') {
    $sql .= ' AND g.is_active = 0';
}

$sql .= ' ORDER BY g.game_name, p.platform_name LIMIT 200';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$games = $stmt->fetchAll();

foreach ($games as &$g) {
    $g['tag_ids'] = $g['tag_ids'] === null ? [] : array_map('intval', explode(',', $g['tag_ids']));
}
unset($g);

echo json_encode($games);