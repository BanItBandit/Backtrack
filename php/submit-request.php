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
    flash_set('requests', 'Your session expired. Please try again.', false);
    header('Location: settings.php');
    exit;
}

$uid        = $_SESSION['user_id'];
$title      = trim($_POST['requested_title'] ?? '');
$platformId = (int) ($_POST['platform_id'] ?? 0);
$notes      = trim($_POST['notes'] ?? '');
$error      = null;

if ($title === '' || mb_strlen($title) > 150) {
    $error = 'Enter a game name (150 characters or fewer).';
} elseif (mb_strlen($notes) > 1000) {
    $error = 'Notes must be 1000 characters or fewer.';
}

if ($error === null) {
    $stmt = $pdo->prepare('SELECT 1 FROM Platforms WHERE platform_id = ?');
    $stmt->execute([$platformId]);
    if (!$stmt->fetchColumn()) {
        $error = 'Please choose a platform.';
    }
}

// Already in the catalog?
if ($error === null) {
    $stmt = $pdo->prepare('SELECT 1 FROM Games WHERE game_name = ? AND platform_id = ?');
    $stmt->execute([$title, $platformId]);
    if ($stmt->fetchColumn()) {
        $error = 'That game is already in the catalog.';
    }
}

// Already asked for and still pending?
if ($error === null) {
    $stmt = $pdo->prepare(
        "SELECT 1 FROM GameRequests
         WHERE user_id = ? AND requested_title = ? AND platform_id = ? AND status = 'Pending'"
    );
    $stmt->execute([$uid, $title, $platformId]);
    if ($stmt->fetchColumn()) {
        $error = 'You already have a pending request for that game.';
    }
}

// Cap on open requests, so one account can't flood the admin queue.
if ($error === null) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM GameRequests WHERE user_id = ? AND status = 'Pending'");
    $stmt->execute([$uid]);
    if ($stmt->fetchColumn() >= 10) {
        $error = 'You have 10 pending requests. Please wait for some to be reviewed.';
    }
}

if ($error === null) {
    $stmt = $pdo->prepare(
        'INSERT INTO GameRequests (user_id, requested_title, platform_id, notes) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$uid, $title, $platformId, $notes === '' ? null : $notes]);
}

flash_set('requests', $error ?? 'Request submitted. An admin will review it.', $error === null);
header('Location: settings.php');
exit;