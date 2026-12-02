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
    flash_set('account', 'Your session expired. Please try again.', false);
    header('Location: settings.php');
    exit;
}

$email       = trim($_POST['email'] ?? '');
$displayName = trim($_POST['display_name'] ?? '');
$error       = null;

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
    $error = 'Please enter a valid email address.';
} elseif (mb_strlen($displayName) > 50) {
    $error = 'Display name must be 50 characters or fewer.';
} else {
    $stmt = $pdo->prepare('SELECT 1 FROM Users WHERE email = ? AND user_id <> ?');
    $stmt->execute([$email, $_SESSION['user_id']]);
    if ($stmt->fetchColumn()) {
        $error = 'That email is already in use.';
    }
}

if ($error === null) {
    try {
        $stmt = $pdo->prepare('UPDATE Users SET email = ?, display_name = ? WHERE user_id = ?');
        $stmt->execute([$email, $displayName === '' ? null : $displayName, $_SESSION['user_id']]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {      // unique email, in case two requests race
            $error = 'That email is already in use.';
        } else {
            throw $e;
        }
    }
}

flash_set('account', $error ?? 'Account updated.', $error === null);
header('Location: settings.php');
exit;