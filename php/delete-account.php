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

$uid      = $_SESSION['user_id'];
$password = $_POST['password'] ?? '';

$stmt = $pdo->prepare('SELECT password_hash, is_admin FROM Users WHERE user_id = ?');
$stmt->execute([$uid]);
$user  = $stmt->fetch();
$error = null;

if (!$user || !password_verify($password, $user['password_hash'])) {
    $error = 'Incorrect password. Your account was not deleted.';
} elseif ($user['is_admin']) {
    $admins = $pdo->query('SELECT COUNT(*) FROM Users WHERE is_admin = 1')->fetchColumn();
    if ($admins <= 1) {
        $error = "You're the only admin, so this account can't be deleted. Make another admin first.";
    }
}

if ($error !== null) {
    flash_set('account', $error, false);
    header('Location: settings.php');
    exit;
}

// The foreign keys cascade, so this also removes the library, wishlist, and requests.
$stmt = $pdo->prepare('DELETE FROM Users WHERE user_id = ?');
$stmt->execute([$uid]);

// Log out: clear the session and its cookie.
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

header('Location: login.php');
exit;