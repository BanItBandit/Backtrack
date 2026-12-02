<?php
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
require_api_admin($pdo, true);

$gameId = (int) ($_POST['game_id'] ?? 0);
$active = ($_POST['active'] ?? '') === '1' ? 1 : 0;

// Games are never deleted: deactivating hides them from the catalog only.
$stmt = $pdo->prepare('UPDATE Games SET is_active = ? WHERE game_id = ?');
$stmt->execute([$active, $gameId]);

echo json_encode(['ok' => true]);