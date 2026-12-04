<?php
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';

require_api_post();

$gameId = (int) ($_POST['game_id'] ?? 0);
$status = $_POST['status'] ?? '';

$allowed = ['Wishlist', 'Backlog', 'Playing', 'On Hold', 'Completed'];

if ($gameId < 1 || !in_array($status, $allowed, true)) {
    json_error(400, 'Invalid game or status');
}

$pdo->beginTransaction();

try {
    if ($status === 'Wishlist') {
        $stmt = $pdo->prepare(
            'DELETE FROM UserLibraryEntries
             WHERE user_id = ? AND game_id = ?'
        );
        $stmt->execute([$_SESSION['user_id'], $gameId]);

        $stmt = $pdo->prepare(
            'INSERT INTO WishlistEntries (user_id, game_id)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE game_id = VALUES(game_id)'
        );
        $stmt->execute([$_SESSION['user_id'], $gameId]);
    } else {
        $stmt = $pdo->prepare(
            'DELETE FROM WishlistEntries
             WHERE user_id = ? AND game_id = ?'
        );
        $stmt->execute([$_SESSION['user_id'], $gameId]);

        $stmt = $pdo->prepare(
            'INSERT INTO UserLibraryEntries (user_id, game_id, status)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE status = VALUES(status)'
        );
        $stmt->execute([$_SESSION['user_id'], $gameId, $status]);
    }

    $pdo->commit();

    echo json_encode(['ok' => true]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->getMessage());
    json_error(500, 'Could not update game status');
}
