<?php
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
require_api_admin($pdo, true);

$tagId = (int) ($_POST['tag_id'] ?? 0);

// GameTagAssignments cascades, so the tag is also removed from every game.
$stmt = $pdo->prepare('DELETE FROM Tags WHERE tag_id = ?');
$stmt->execute([$tagId]);

echo json_encode(['ok' => true]);