<?php
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
require_api_admin($pdo, true);

$userId = (int) ($_POST['user_id'] ?? 0);
$admin  = ($_POST['admin'] ?? '') === '1' ? 1 : 0;

// The page hides the button on your own row, but the server must enforce it too.
if ($userId === (int) $_SESSION['user_id']) {
    json_error(400, "You can't change your own role.");
}

$stmt = $pdo->prepare('UPDATE Users SET is_admin = ? WHERE user_id = ?');
$stmt->execute([$admin, $userId]);

echo json_encode(['ok' => true]);