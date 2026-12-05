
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
$requestedPreviousGameId = $_GET['exclude_game_id'] ?? '';
$previousGameId = is_scalar($requestedPreviousGameId)
    ? filter_var($requestedPreviousGameId, FILTER_VALIDATE_INT)
    : false;

if ($previousGameId === false || $previousGameId < 1) {
    $previousGameId = null;
}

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

$requestedStatuses = $_GET['statuses'] ?? null;

$selectedStatuses = is_array($requestedStatuses)
    ? array_values(array_intersect(
        $allowedStatuses,
        $requestedStatuses
    ))
    : ($submitted ? [] : ['Backlog', 'Playing', 'On Hold']);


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
$errorMessage = null;
$noGamesFound = false;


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


        // Prefer a different game on rerolls, but allow the same game if it's the only match.
        if ($previousGameId !== null) {
            $sql .= ' ORDER BY (g.game_id = ?) ASC, RAND() LIMIT 1';
            $params[] = $previousGameId;
        } else {
            $sql .= ' ORDER BY RAND() LIMIT 1';
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $game = $stmt->fetch();


        if (!$game) {
            $noGamesFound = true;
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
    <link rel="icon" type="image/png" href="../images/flavicon.png">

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


    <form id="picker-form" class="picker-form" method="GET">
      <?php if ($game): ?>
        <input type="hidden" name="exclude_game_id" value="<?= (int) $game['game_id'] ?>">
      <?php endif; ?>
      <div class="picker-clear">
          <a href="picker.php">Clear Filters</a>
      </div>

        <div class="picker-filters">

            <!-- Game preferences -->
            <section class="picker-panel game-preferences">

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

    <?php if ($errorMessage): ?>
        <p class="field-hint" role="alert"><?= htmlspecialchars($errorMessage) ?></p>
    <?php endif; ?>

    <dialog id="game-dialog" class="game-dialog" closedby="any"
    data-game-id="<?= $game ? (int) $game['game_id'] : '' ?>">
        <button type="button" class="dialog-close"
            aria-label="Close">&times;</button>
        <div class="dialog-body">
            <h2>Oh wow! You got:</h2>
            <img id="dialog-cover" class="dialog-cover" src="" alt="">
            <h3 id="dialog-title"></h3>
            <p id="dialog-platform" class="dialog-meta"></p>
            <p id="dialog-description"></p>
            <label for="dialog-tags" class="tag-picker-label">Tags:</label>
            <ul id="dialog-tags" class="tag-list"></ul>
            <div class="dialog-actions">
                <?php if ($game): ?>
                <a id="dialog-library-link"
                href="library.php?open_game=<?= (int) $game['game_id'] ?>"
                class="button view-library-button">
                    View in My Library
                </a>
                <?php endif; ?>
                <button type="submit" form="picker-form" name="pick" value="1" id="roll-again">
                    Roll Again
                </button>
            </div>
        </div>
        <canvas id="dialog-confetti"
            class="dialog-confetti" aria-hidden="true"></canvas>
    </dialog>

    <?php if ($noGamesFound): ?>
    <dialog id="no-games-dialog" closedby="any" class="game-dialog no-games-dialog"
        aria-labelledby="no-games-title" aria-describedby="no-games-message">
        <div class="dialog-body">
            <h2 id="no-games-title">Sorry, no games found</h2>
            <p id="no-games-message">
                No games in your library match those filters. Add some games or change your filters, then try again.
            </p>
            <div class="dialog-actions">
                <a class="button" href="browse.php">Browse Games</a>
                <form method="dialog">
                    <button type="submit" class="button">Change filters</button>
                </form>
            </div>
        </div>
    </dialog>
    <?php endif; ?>

</main>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.3/dist/confetti.browser.min.js"></script>
<script>
  const dialogConfetti = confetti.create(
    document.getElementById('dialog-confetti'),
    { resize: true }
  );

  document.getElementById('game-dialog').addEventListener('gameloaded', () => {
    const url = new URL(window.location.href);
    url.searchParams.delete('pick');
    url.searchParams.delete('exclude_game_id');
    window.history.replaceState(null, '', url.pathname + url.search + url.hash);

    requestAnimationFrame(() => {
      dialogConfetti({ particleCount: 100, spread: 70, origin: { y: 0.6 } });
    });
  });

</script>
<?php if ($noGamesFound): ?>
<script>
  document.getElementById('no-games-dialog').showModal();
</script>
<?php endif; ?>
<script src="../js/game-dialog.js"></script>
</body>
</html>
