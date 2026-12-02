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

$gameId = (int) ($_POST['game_id'] ?? 0);
$error  = null;

$stmt = $pdo->prepare('SELECT 1 FROM Games WHERE game_id = ?');
$stmt->execute([$gameId]);
if (!$stmt->fetchColumn()) {
    $error = 'That game no longer exists.';
}

if ($error === null) {
    [$fields, $tagIds, $error] = read_game_form($pdo, $_POST, $gameId);
}

if ($error === null) {
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'UPDATE Games
             SET game_name = ?, platform_id = ?, game_description = ?,
                 number_players_local_min = ?,  number_players_local_max = ?,
                 number_players_online_min = ?, number_players_online_max = ?
             WHERE game_id = ?'
        );
        $stmt->execute([
            $fields['game_name'], $fields['platform_id'], $fields['game_description'],
            $fields['number_players_local_min'],  $fields['number_players_local_max'],
            $fields['number_players_online_min'], $fields['number_players_online_max'],
            $gameId,
        ]);

        // Replace the tag list: remove the old links, add the checked ones.
        $stmt = $pdo->prepare('DELETE FROM GameTagAssignments WHERE game_id = ?');
        $stmt->execute([$gameId]);

        $link = $pdo->prepare('INSERT INTO GameTagAssignments (game_id, tag_id) VALUES (?, ?)');
        foreach ($tagIds as $tagId) {
            $link->execute([$gameId, $tagId]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log($e->getMessage());
        $error = ($e instanceof PDOException && $e->getCode() === '23000')
            ? 'That game already exists for that platform.'
            : 'Could not save the changes. Please try again.';
    }
}

flash_set('admin', $error ?? 'Saved changes to "' . $fields['game_name'] . '".', $error === null);
header('Location: settings.php');
exit;