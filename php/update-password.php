<?php
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: settings.php');
    exit;
}

if (!csrf_valid()) {
    flash_set('security', 'Your session expired. Please try again.', false);
    header('Location: settings.php');
    exit;
}

// Passwords are NOT trimmed: spaces are allowed in them.
$current = $_POST['current_password'] ?? '';
$new     = $_POST['new_password'] ?? '';
$confirm = $_POST['confirm_password'] ?? '';
$error   = null;

$stmt = $pdo->prepare('SELECT password_hash FROM Users WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$hash = $stmt->fetchColumn();

if (!$hash || !password_verify($current, $hash)) {
    $error = 'Your current password is incorrect.';
} elseif (strlen($new) < 8) {
    $error = 'New password must be at least 8 characters.';
} elseif (strlen($new) > 72) {
    $error = 'New password must be 72 characters or fewer.';
} elseif ($new !== $confirm) {
    $error = 'New password and confirmation do not match.';
} elseif (password_verify($new, $hash)) {
    $error = 'New password must be different from your current one.';
}

if ($error === null) {
    $stmt = $pdo->prepare('UPDATE Users SET password_hash = ? WHERE user_id = ?');
    $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id']]);
    session_regenerate_id(true);
}

flash_set('security', $error ?? 'Password updated.', $error === null);
header('Location: settings.php');
exit;