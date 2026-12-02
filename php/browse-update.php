<?php
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';

require_api_post();

$gameId = (int) ($_POST['game_id'] ?? 0);
$status = $_POST['status'] ?? '';

$allowed = ['Wishlist', 'Backlog', 'Playing', 'Completed'];

if (!in_array($status, $allowed, true)) {
    http_response_code(400);
    exit;
}

// Add to WishlistEnrtries if status is Wishlist, otherwise move to UserLibraryEntries
$pdo->beginTransaction();

try {

    $stmt = $pdo->prepare(
        'INSERT INTO WishlistEntries
         (user_id, game_id)
         VALUES (?, ?)'
    );

    $stmt->execute([
        $_SESSION['user_id'],
        $gameId
    ]);

    $pdo->commit();

    echo json_encode([
        'ok' => true
    ]);

} catch (Throwable $e) {

    $pdo->rollBack();
    die($e->getMessage());

    // http_response_code(500);

    // echo json_encode([
    //     'ok' => false
    // ]);
}
