
<?php
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

require_login();
$activeNav = 'picker';

$userId = $_SESSION['user_id'];

$selectedTags = array_values(array_unique(array_filter(
    array_map('intval', $_GET['tag_ids'] ?? []),
    function ($id) {
        return $id > 0;
    }
)));

$selectedPlatform = (int) ($_GET['platform_id'] ?? 0);
$playerMode = $_GET['player_mode'] ?? 'any';
$playerCount = filter_var($_GET['player_count'] ?? '', FILTER_VALIDATE_INT);

$allowedModes = ['any', 'single', 'local', 'online'];

if (!in_array($playerMode, $allowedModes, true)) {
    $playerMode = 'any';
}

if ($playerCount === false || $playerCount < 2 || $playerCount > 255) {
    $playerCount = null;
}

$requireAllTags = isset($_GET['require_all_tags']);

$allowedStatuses = ['Backlog', 'Playing', 'On Hold', 'Completed'];

$submitted = isset($_GET['pick']);

$selectedStatuses = $submitted
    ? array_values(array_intersect(
        $allowedStatuses,
        $_GET['statuses'] ?? []
    ))
    : ['Backlog', 'Playing', 'On Hold'];


// Load available tags.
$tagStmt = $pdo->query(
    'SELECT tag_id, tag_name, category
     FROM Tags
     ORDER BY category, tag_name'
);

$tags = $tagStmt->fetchAll();


// Group tags by category.
$tagsByCategory = [];

foreach ($tags as $tag) {
    $category = $tag['category'] ?: 'Other';
    $tagsByCategory[$category][] = $tag;
}


// Load platforms.
$platformStmt = $pdo->query(
    'SELECT platform_id, platform_name
     FROM Platforms
     ORDER BY platform_name'
);

$platforms = $platformStmt->fetchAll();


$game = null;
$gameTags = [];
$errorMessage = null;
$matchCount = 0;


// Run the picker when the form is submitted.
if ($submitted) {

    if (empty($selectedStatuses)) {
        $errorMessage = 'Please select at least one library status.';
    } else {

        $sql = '
            SELECT
                g.game_id,
                g.game_name,
                g.game_description,
                g.cover_image,
                p.platform_name,
                ule.status

            FROM UserLibraryEntries ule

            JOIN Games g
                ON g.game_id = ule.game_id

            JOIN Platforms p
                ON p.platform_id = g.platform_id

            WHERE ule.user_id = ?
              AND g.is_active = TRUE
        ';

        $params = [$userId];


        // Library status filter.
        $placeholders = implode(
            ',',
            array_fill(0, count($selectedStatuses), '?')
        );

        $sql .= " AND ule.status IN ($placeholders)";
        $params = array_merge($params, $selectedStatuses);


        // Platform filter.
        if ($selectedPlatform > 0) {
            $sql .= ' AND g.platform_id = ?';
            $params[] = $selectedPlatform;
        }


        // Tag filter.
        if (!empty($selectedTags)) {

            $tagPlaceholders = implode(
                ',',
                array_fill(0, count($selectedTags), '?')
            );

            if ($requireAllTags) {

                $sql .= "
                    AND (
                        SELECT COUNT(DISTINCT gta.tag_id)
                        FROM GameTagAssignments gta
                        WHERE gta.game_id = g.game_id
                          AND gta.tag_id IN ($tagPlaceholders)
                    ) = ?
                ";

                $params = array_merge(
                    $params,
                    $selectedTags,
                    [count($selectedTags)]
                );

            } else {

                $sql .= "
                    AND EXISTS (
                        SELECT 1
                        FROM GameTagAssignments gta
                        WHERE gta.game_id = g.game_id
                          AND gta.tag_id IN ($tagPlaceholders)
                    )
                ";

                $params = array_merge($params, $selectedTags);
            }
        }


        // Player type filter.
        if ($playerMode === 'single') {

            $sql .= '
                AND g.number_players_local_min <= 1
                AND g.number_players_local_max >= 1
                AND g.number_players_local_min IS NOT NULL
                AND g.number_players_local_max IS NOT NULL
            ';

        } elseif ($playerMode === 'local') {

            $sql .= '
                AND g.number_players_local_min IS NOT NULL
                AND g.number_players_local_max IS NOT NULL
                AND g.number_players_local_max >= 2
            ';

            if ($playerCount !== null) {
                $sql .= '
                    AND g.number_players_local_min <= ?
                    AND g.number_players_local_max >= ?
                ';

                $params[] = $playerCount;
                $params[] = $playerCount;
            }

        } elseif ($playerMode === 'online') {

            $sql .= '
                AND g.number_players_online_min IS NOT NULL
                AND g.number_players_online_max IS NOT NULL
                AND g.number_players_online_max >= 2
            ';

            if ($playerCount !== null) {
                $sql .= '
                    AND g.number_players_online_min <= ?
                    AND g.number_players_online_max >= ?
                ';

                $params[] = $playerCount;
                $params[] = $playerCount;
            }
        }


        // Count all games matching the filters.
        $countSql = "SELECT COUNT(*) FROM ($sql) AS matching_games";

        $countStmt = $pdo->prepare($countSql);
        $countStmt->execute($params);

        $matchCount = (int) $countStmt->fetchColumn();

        // Pick one random matching game.
        $sql .= ' ORDER BY RAND() LIMIT 1';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $game = $stmt->fetch();


        if (!$game) {
            $errorMessage = 'No games in your library matched those filters. Try changing your selections.';
        } else {

            // Load the selected game's tags.
            $gameTagStmt = $pdo->prepare(
                'SELECT t.tag_name
                 FROM GameTagAssignments gta
                 JOIN Tags t ON t.tag_id = gta.tag_id
                 WHERE gta.game_id = ?
                 ORDER BY t.tag_name'
            );

            $gameTagStmt->execute([$game['game_id']]);
            $gameTags = $gameTagStmt->fetchAll(PDO::FETCH_COLUMN);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pick For Me - Backtrack</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Oxanium:wght@500&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../css/base.css">
    <link rel="stylesheet" href="../css/picker.css">
    <meta name="csrf-token" content="<?= htmlspecialchars(csrf_token()) ?>">

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const playerOptions = document.querySelectorAll('input[name="player_mode"]');
            const playerCountField = document.querySelector('.player-count-field');

            function updatePlayerCount() {
                const selected = document.querySelector('input[name="player_mode"]:checked');
                const show = selected && ['local', 'online'].includes(selected.value);

                playerCountField.hidden = !show;
            }

            playerOptions.forEach(option => {
                option.addEventListener('change', updatePlayerCount);
            });

            updatePlayerCount();
        });
    </script>
</head>

<body>

<?php require __DIR__ . '/includes/header.php'; ?>

<main class="picker-page">

    <div class="picker-heading">
        <h1>Pick For Me</h1>
        <p>Can't decide what to play? Let Backtrack choose for you.</p>
    </div>


    <form class="picker-form" method="GET">
      <div class="picker-clear">
          <a href="picker.php">Clear Filters</a>
      </div>

        <div class="picker-filters">

            <!-- Game preferences -->
            <section class="picker-panel">

                <h2>Game Preferences</h2>

                <div class="picker-field">
                    <label for="tags">Tags</label>

                    <select id="tags" name="tag_ids[]" multiple size="7">

                        <?php foreach ($tagsByCategory as $category => $categoryTags): ?>

                            <optgroup label="<?= htmlspecialchars($category) ?>">

                                <?php foreach ($categoryTags as $tag): ?>

                                    <option
                                        value="<?= (int) $tag['tag_id'] ?>"
                                        <?= in_array((int) $tag['tag_id'], $selectedTags, true) ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($tag['tag_name']) ?>
                                    </option>

                                <?php endforeach; ?>

                            </optgroup>

                        <?php endforeach; ?>

                    </select>

                    <p class="field-hint">
                        Hold Ctrl (Windows) or Command (Mac) to select multiple tags.
                    </p>
                </div>


                <label class="checkbox-label">
                    <input
                        type="checkbox"
                        name="require_all_tags"
                        value="1"
                        <?= $requireAllTags ? 'checked' : '' ?>
                    >
                    Require all selected tags
                </label>


                <div class="picker-field">

                    <label for="platform">Platform</label>

                    <select id="platform" name="platform_id">

                        <option value="">All Platforms</option>

                        <?php foreach ($platforms as $platform): ?>

                            <option
                                value="<?= (int) $platform['platform_id'] ?>"
                                <?= $selectedPlatform === (int) $platform['platform_id'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($platform['platform_name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

            </section>


            <!-- Player preferences -->
            <section class="picker-panel">

                <h2>Player Preferences</h2>

                <div class="player-options">

                    <?php
                    $playerChoices = [
                        'any' => 'Any',
                        'single' => 'Single Player',
                        'local' => 'Local Multiplayer',
                        'online' => 'Online Multiplayer'
                    ];
                    ?>

                    <?php foreach ($playerChoices as $value => $label): ?>

                        <label class="radio-label">
                            <input
                                type="radio"
                                name="player_mode"
                                value="<?= $value ?>"
                                <?= $playerMode === $value ? 'checked' : '' ?>
                            >
                            <?= $label ?>
                        </label>

                    <?php endforeach; ?>

                </div>


                <div class="picker-field player-count-field" hidden>

                    <label for="player_count">Number of Players</label>

                    <input
                        type="number"
                        id="player_count"
                        name="player_count"
                        min="2"
                        max="255"
                        placeholder="e.g. 4"
                        value="<?= $playerCount !== null ? (int) $playerCount : '' ?>"
                    >

                    <p class="field-hint">
                        Leave blank to allow any supported player count.
                    </p>

                </div>

            </section>


            <!-- Library status -->
            <section class="picker-panel picker-status-panel">

                <h2>Library Status</h2>

                <p class="field-hint">
                    Choose which games Backtrack can pick from.
                </p>

                <div class="status-options">

                    <?php foreach ($allowedStatuses as $status): ?>

                        <label class="checkbox-label">

                            <input
                                type="checkbox"
                                name="statuses[]"
                                value="<?= htmlspecialchars($status) ?>"
                                <?= in_array($status, $selectedStatuses, true) ? 'checked' : '' ?>
                            >

                            <?= htmlspecialchars($status) ?>

                        </label>

                    <?php endforeach; ?>

                </div>

            </section>

        </div>


        <div class="picker-action">

            <button type="submit" name="pick" value="1" class="pick-button">
                <?= $game ? 'Pick Again' : 'Pick A Game' ?>
            </button>

        </div>

    </form>


    <!-- Results -->
    <section class="picker-result">

        <h2>Your Pick</h2>

        <?php if ($errorMessage): ?>

            <div class="result-placeholder">
                <h3>No Game Found</h3>
                <p><?= htmlspecialchars($errorMessage) ?></p>
            </div>

        <?php elseif ($game): ?>

            <div class="picker-result-card">

                <?php if (!empty($game['cover_image'])): ?>

                    <img
                        src="../images/covers/<?= rawurlencode(basename($game['cover_image'])) ?>"
                        alt="<?= htmlspecialchars($game['game_name']) ?> cover"
                        class="result-cover"
                    >

                <?php else: ?>

                    <div class="result-cover result-cover-placeholder">
                        No Cover
                    </div>

                <?php endif; ?>


                <div class="result-details">

                    <h3>
                        <a href="#" data-game-id="<?= (int) $game['game_id'] ?>">
                            <?= htmlspecialchars($game['game_name']) ?>
                        </a>
                    </h3>

                    <p><?= htmlspecialchars($game['platform_name']) ?></p>

                    <span class="result-status">
                        <?= htmlspecialchars($game['status']) ?>
                    </span>

                    <?php if (!empty($gameTags)): ?>

                        <div class="result-tags">

                            <?php foreach ($gameTags as $tag): ?>

                                <span><?= htmlspecialchars($tag) ?></span>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                    <?php if (!empty($game['game_description'])): ?>

                        <p class="result-description">
                            <?= htmlspecialchars($game['game_description']) ?>
                        </p>

                    <?php endif; ?>

                </div>

                <p class="match-count">
                    <?= $matchCount ?> games matched your filters.
                </p>

            </div>

        <?php else: ?>

            <div class="result-placeholder">
                <div class="placeholder-icon">?</div>
                <h3>Ready to find something to play?</h3>
                <p>Your randomly selected game will appear here.</p>
            </div>

        <?php endif; ?>

    </section>

    <dialog id="game-dialog" class="game-dialog">
      <button type="button" class="dialog-close" aria-label="Close">&times;</button>
      <img id="dialog-cover" class="dialog-cover" src="" alt="">
      <div class="dialog-body">
        <h2 id="dialog-title"></h2>
        <p id="dialog-platform" class="dialog-meta"></p>
        <p id="dialog-description"></p>
        <ul id="dialog-tags" class="tag-list"></ul>
        <!-- <div class="status-control" role="radiogroup" aria-label="Play status">
            <label><input type="radio" name="status" value="Backlog"><span>Backlog</span></label>
            <label><input type="radio" name="status" value="Playing"><span>Playing</span></label>
            <label><input type="radio" name="status" value="On Hold"><span>On Hold</span></label>
            <label><input type="radio" name="status" value="Completed"><span>Completed</span></label>
        </div> -->
        <!-- <button type="button" id="remove-button" class="remove-button">Remove from library</button> -->
      </div>
    </dialog>

</main>

<script src="../js/game-dialog.js"></script>
</body>
</html>
