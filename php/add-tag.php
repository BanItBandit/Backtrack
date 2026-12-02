<?php
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';
require_admin($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: settings.php');
    exit;
}

if (!csrf_valid()) {
    flash_set('admin', 'Your session expired. Please try again.', false);
    header('Location: settings.php');
    exit;
}

$name     = trim($_POST['tag_name'] ?? '');
$category = $_POST['category'] ?? '';
$error    = null;

if ($name === '' || mb_strlen($name) > 50) {
    $error = 'Enter a tag name (50 characters or fewer).';
} elseif (!in_array($category, TAG_CATEGORIES, true)) {
    $error = 'Please choose a category.';
}

if ($error === null) {
    try {
        $stmt = $pdo->prepare('INSERT INTO Tags (tag_name, category) VALUES (?, ?)');
        $stmt->execute([$name, $category]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {      // unique tag_name
            $error = 'A tag with that name already exists.';
        } else {
            throw $e;
        }
    }
}

flash_set('admin', $error ?? 'Added the tag "' . $name . '".', $error === null);
header('Location: settings.php');
exit;