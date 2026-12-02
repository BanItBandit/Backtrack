<?php
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
require_api_admin($pdo, true);

$tagId = (int) ($_POST['tag_id'] ?? 0);
$name  = trim($_POST['tag_name'] ?? '');

if ($name === '' || mb_strlen($name) > 50) {
    json_error(400, 'Enter a tag name (50 characters or fewer).');
}

try {
    $stmt = $pdo->prepare('UPDATE Tags SET tag_name = ? WHERE tag_id = ?');
    $stmt->execute([$name, $tagId]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        json_error(409, 'A tag with that name already exists.');
    }
    throw $e;
}

echo json_encode(['ok' => true]);