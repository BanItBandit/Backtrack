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

$name        = trim($_POST['game_name'] ?? '');
$platformId  = (int) ($_POST['platform_id'] ?? 0);
$description = trim($_POST['game_description'] ?? '');
$error       = null;

// ---- basic fields ----
if ($name === '' || mb_strlen($name) > 150) {
    $error = 'Enter a game name (150 characters or fewer).';
} elseif (mb_strlen($description) > 2000) {
    $error = 'Description must be 2000 characters or fewer.';
}

if ($error === null) {
    $stmt = $pdo->prepare('SELECT 1 FROM Platforms WHERE platform_id = ?');
    $stmt->execute([$platformId]);
    if (!$stmt->fetchColumn()) {
        $error = 'Please choose a platform.';
    }
}

if ($error === null) {
    $stmt = $pdo->prepare('SELECT 1 FROM Games WHERE game_name = ? AND platform_id = ?');
    $stmt->execute([$name, $platformId]);
    if ($stmt->fetchColumn()) {
        $error = 'That game already exists for that platform.';
    }
}

// ---- player counts: blank = mode not supported; otherwise a min AND a max ----
$counts = [];
foreach (['local', 'online'] as $mode) {
    foreach (['min', 'max'] as $end) {
        $key = "number_players_{$mode}_{$end}";
        $raw = trim($_POST[$key] ?? '');
        if ($raw === '') {
            $counts[$key] = null;
        } elseif (ctype_digit($raw) && (int) $raw <= 255) {
            $counts[$key] = (int) $raw;
        } elseif ($error === null) {
            $error = 'Player counts must be whole numbers from 0 to 255.';
        }
    }
    if ($error === null) {
        $min = $counts["number_players_{$mode}_min"];
        $max = $counts["number_players_{$mode}_max"];
        if (($min === null) !== ($max === null)) {
            $error = "Enter both a minimum and a maximum for $mode players, or leave both blank.";
        } elseif ($min !== null && $min > $max) {
            $error = "The $mode minimum can't be higher than the maximum.";
        }
    }
}

// ---- tags: keep only ids that really exist ----
$tagIds = array_values(array_unique(array_map('intval', (array) ($_POST['tag_ids'] ?? []))));
$valid  = $pdo->query('SELECT tag_id FROM Tags')->fetchAll(PDO::FETCH_COLUMN);
$tagIds = array_values(array_intersect($tagIds, $valid));

// ---- cover image (optional) ----
$upload = $_FILES['cover_image'] ?? null;
$hasUpload = $upload !== null && $upload['error'] !== UPLOAD_ERR_NO_FILE;
$ext = null;

if ($error === null && $hasUpload) {
    $allowed = [IMAGETYPE_JPEG => 'jpeg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];

    if ($upload['error'] !== UPLOAD_ERR_OK) {
        $error = 'The cover image could not be uploaded.';
    } elseif ($upload['size'] > 2 * 1024 * 1024) {
        $error = 'Cover image must be 2 MB or smaller.';
    } else {
        $info = @getimagesize($upload['tmp_name']);   // [width, height, type, ...] or false
        if ($info === false || !isset($allowed[$info[2]])) {
            $error = 'Cover must be a JPEG, PNG, or WebP image.';
        } elseif ($info[0] !== $info[1]) {
            $error = 'Cover image must be square (same width and height).';
        } elseif ($info[0] < 200) {
            $error = 'Cover image must be at least 200×200 pixels.';
        } else {
            $ext = $allowed[$info[2]];
        }
    }
}

// ---- save: file first, then the database rows in one transaction ----
if ($error === null) {
    $coverName = null;
    $savedPath = null;

    try {
        if ($hasUpload) {
            $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
            $slug = substr($slug !== '' ? $slug : 'game', 0, 40);
            $coverName = $slug . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
            $savedPath = __DIR__ . '/../images/covers/' . $coverName;

            if (!move_uploaded_file($upload['tmp_name'], $savedPath)) {
                $savedPath = null;
                throw new RuntimeException('Could not move the uploaded cover.');
            }
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'INSERT INTO Games (game_name, platform_id, game_description, cover_image,
                                number_players_local_min, number_players_local_max,
                                number_players_online_min, number_players_online_max)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $name, $platformId, $description === '' ? null : $description, $coverName,
            $counts['number_players_local_min'],  $counts['number_players_local_max'],
            $counts['number_players_online_min'], $counts['number_players_online_max'],
        ]);
        $gameId = (int) $pdo->lastInsertId();

        $link = $pdo->prepare('INSERT INTO GameTagAssignments (game_id, tag_id) VALUES (?, ?)');
        foreach ($tagIds as $tagId) {
            $link->execute([$gameId, $tagId]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($savedPath !== null && file_exists($savedPath)) {
            unlink($savedPath);      // don't leave an orphan image behind
        }
        error_log($e->getMessage());
        $error = ($e instanceof PDOException && $e->getCode() === '23000')
            ? 'That game already exists for that platform.'
            : 'Could not add the game. Please try again.';
    }
}

flash_set('admin', $error ?? 'Added "' . $name . '" to the catalog.', $error === null);
header('Location: settings.php');
exit;