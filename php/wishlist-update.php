<?php
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';

require_api_post();

$gameId = (int) ($_POST['game_id'] ?? 0);
$status = $_POST['status'] ?? '';

$allowed = ['Backlog', 'Playing', 'On Hold', 'Completed'];

if (!in_array($status, $allowed, true)) {
    http_response_code(400);
    exit;
}

$pdo->beginTransaction();

try {

    // Remove from wishlist
    $stmt = $pdo->prepare(
        'DELETE FROM WishlistEntries
         WHERE user_id = ? AND game_id = ?'
    );

    $stmt->execute([
        $_SESSION['user_id'],
        $gameId
    ]);

    // Add to library
    $stmt = $pdo->prepare(
        'INSERT INTO UserLibraryEntries
        (user_id, game_id, status)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE status = VALUES(status)'
    );

    $stmt->execute([
        $_SESSION['user_id'],
        $gameId,
        $status
    ]);

    $pdo->commit();

    echo json_encode(['ok' => true]);

} catch (Throwable $e) {

    $pdo->rollBack();

    http_response_code(500);

    echo json_encode([
        'ok' => false
    ]);
}