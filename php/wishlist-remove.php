<?php
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';

require_api_post();

$gameId = (int) ($_POST['game_id'] ?? 0);

$stmt = $pdo->prepare(
    'DELETE FROM WishlistEntries WHERE user_id = ? AND game_id = ?'
);

$stmt->execute([
    $_SESSION['user_id'],
    $gameId
]);

echo json_encode(['ok' => true]);