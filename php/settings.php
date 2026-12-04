<?php
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';
require_login();
$activeNav = 'settings';


$stmt = $pdo->prepare('SELECT username, display_name, email, is_admin FROM Users WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
$flash = flash_take();
$stmt = $pdo->prepare(
    'SELECT r.requested_title, r.status, r.created_at, p.platform_name
     FROM GameRequests r
     JOIN Platforms p ON p.platform_id = r.platform_id
     WHERE r.user_id = ?
     ORDER BY r.created_at DESC'
);
$stmt->execute([$_SESSION['user_id']]);
$myRequests = $stmt->fetchAll();
$tagsByCategory = !empty($user['is_admin']) ? load_tags_by_category($pdo) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Settings - Backtrack</title>
  <link rel="icon" type="image/png" href="../images/flavicon.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500&family=Oxanium:wght@500&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="../css/base.css">
  <link rel="stylesheet" href="../css/settings.css">
  <meta name="csrf-token" content="<?= htmlspecialchars(csrf_token()) ?>">
  <script src="../js/settings.js" defer></script>
</head>
<body>
  <?php require __DIR__ . '/includes/header.php'; ?>
  <div class="settings-page">

    <main class="settings-main">

      <section class="settings-card" data-open-tab="<?= htmlspecialchars($flash['tab'] ?? '') ?>">

        <div class="status-control <?= !empty($user['is_admin']) ? 'admin-tabs' : 'user-tabs' ?>"
        role="radiogroup"
        aria-label="Account settings navigation">
          <label><input type="radio" name="settings-tab" value="security"><span>Security</span></label>
          <label><input type="radio" name="settings-tab" value="account"><span>Account</span></label>
          <label><input type="radio" name="settings-tab" value="requests"><span>Requests</span></label>
          <?php if (!empty($user['is_admin'])): ?>
            <label>
              <input type="radio" name="settings-tab" value="admin">
              <span>Admin</span>
            </label>
          <?php endif; ?>
        </div>
        <?php if ($flash): ?>
          <p class="flash <?= $flash['ok'] ? 'flash-ok' : 'flash-error' ?>" role="status">
            <?= htmlspecialchars($flash['message']) ?>
          </p>
        <?php endif; ?>

        <section class="settings-content" id="security">
          <h2>Security Settings</h2>
          <div class="account-settings">
            <button class="button logout" id="logout-button" onclick="window.location.href='logout.php'">
            Logout
            </button>
            <form method="post" action="update-password.php">
              <?= csrf_field() ?>
              <div class="field">
                <label for="current_password">Current Password: </label>
                <input type="password" name="current_password" placeholder="Current Password" required>
              </div>
              <div class="field">
                <input type="password" name="new_password" placeholder="New Password" required>
              </div>
              <div class="field">
                <input type="password" name="confirm_password" placeholder="Confirm New Password" required>
              </div>
              <button type="submit" class="button save-password">Update Password</button>
            </form>
          </div>
        </section>
        <section class="settings-content" id="account">
          <h2>Account Settings</h2>
          <div class="account-settings">
            <form>
              <div class="field">
                <label for="username">Username: </label>
                <input type="text" id="username" class="username-disabled" value="<?= htmlspecialchars($user['username']) ?>" disabled>
              </div>
            </form>
            <form action="update-account.php" method="POST">
              <?= csrf_field() ?>
              <div class="field">
                <label for="email">Email Address: </label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>">
              </div>
              <div class="field">
                <label for="display_name class="tag-picker-label">Display Name: </label>
                <input type="text" id="display_name" name="display_name" value="<?= htmlspecialchars($user['display_name'] ?? '') ?>">
              </div>
              <button type="submit" class="button save-account">Save Account Changes</button>
            </form>
            <h3>Danger Zone:</h3>
            <button class="button delete-button" id="delete-account-button-safe">
            Delete Account
            </button>
          </div>
        </section>
        <section class="settings-content" id="requests">
          <h2>Game Requests</h2>

          <div class="request-submit">
            <h3>Submit a Game Request</h3>
            <p>
              Can't find a game you'd like to track? Submit a request
              and our admin team will review it.
            </p>

            <?php
              $platformStmt = $pdo->query(
                'SELECT platform_id, platform_name
                FROM Platforms
                ORDER BY platform_name ASC'
              );
              $platforms = $platformStmt->fetchAll();
            ?>

            <form method="post" action="submit-request.php">
              <?= csrf_field() ?>
              <div class="field">
                <label for="requested_title">Game Name:</label>
                <input
                  type="text"
                  id="requested_title"
                  name="requested_title"
                  maxlength="150"
                  placeholder="Enter game name"
                  required
                >
              </div>

              <div class="field">
                <label for="platform_id">Platform:</label>
                <select id="platform_id" name="platform_id" required>
                  <option value="">Select a platform</option>
                  <?php foreach ($platforms as $platform): ?>
                    <option value="<?= (int) $platform['platform_id'] ?>">
                      <?= htmlspecialchars($platform['platform_name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="field">
                <label for="notes">Additional Notes (Optional):</label>
                <textarea
                  id="notes"
                  name="notes"
                  placeholder="Anything else you'd like us to know?"
                ></textarea>
              </div>

              <button type="submit" class="button">
                Submit Request
              </button>
            </form>
          </div>

          <div class="request-history">
            <h3>My Game Requests</h3>
            <p>Check the status of your previously submitted requests here.</p>

            <div id="request-status">
              <?php if (!$myRequests): ?>
                <p>You haven't submitted any requests yet.</p>
              <?php else: ?>
                <ul class="request-list">
                  <?php foreach ($myRequests as $r): ?>
                    <li>
                      <div>
                        <strong><?= htmlspecialchars($r['requested_title']) ?></strong>
                        <span class="request-meta">
                          <?= htmlspecialchars($r['platform_name']) ?>
                          &middot; <?= date('M j, Y', strtotime($r['created_at'])) ?>
                        </span>
                      </div>
                      <span class="request-badge request-<?= strtolower($r['status']) ?>">
                        <?= htmlspecialchars($r['status']) ?>
                      </span>
                    </li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </div>
          </div>
        </section>
        
        <?php if (!empty($user['is_admin'])): ?>
        <section class="settings-content" id="admin">
          <h2>Admin Dashboard</h2>
          <p>Manage Backtrack's game catalog, tags, users, and requests.</p>

          <!-- GAME MANAGEMENT -->
          <section class="admin-section">
            <h3>Game Management</h3>

            <div class="admin-panel">
              <h4>Add a Game</h4>

              <form method="post" action="add-game.php" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="field">
                  <label for="game_name">Game Name:</label>
                  <input type="text" id="game_name" name="game_name"
                        maxlength="150" required>
                </div>

                <div class="field">
                  <label for="game_platform">Platform:</label>
                  <select id="game_platform" name="platform_id" required>
                    <option value="">Select a platform</option>
                    <?php foreach ($platforms as $platform): ?>
                      <option value="<?= (int) $platform['platform_id'] ?>">
                        <?= htmlspecialchars($platform['platform_name']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="field">
                  <label for="game_description">Description:</label>
                  <textarea id="game_description" name="game_description"
                            placeholder="Describe the game..."></textarea>
                </div>

                <div class="field">
                  <label for="cover_image">Cover Image:</label>
                  <input type="file" id="cover_image" name="cover_image"
                        accept="image/jpeg,image/png,image/webp">
                  <small>Optional. Must be square. 400×400 pixels is the standard size.
                        JPEG, PNG, or WebP, up to 2 MB.</small>
                </div>

                <div class="field">
                  <small>Leave both blank if the game doesn't support this mode.</small>
                  <label>Local Players:</label>
                  <div class="field-row">
                    <input type="number" name="number_players_local_min"
                          min="0" max="255" placeholder="Minimum">
                    <input type="number" name="number_players_local_max"
                          min="0" max="255" placeholder="Maximum">
                  </div>
                </div>

                <div class="field">
                  <small>Leave both blank if the game doesn't support this mode.</small>
                  <label>Online Players:</label>
                  <div class="field-row">
                    <input type="number" name="number_players_online_min"
                          min="0" max="255" placeholder="Minimum">
                    <input type="number" name="number_players_online_max"
                          min="0" max="255" placeholder="Maximum">
                  </div>
                </div>

                <?php require __DIR__ . '/includes/admin-tag-picker.php'; ?>

                <button type="submit" class="button add-button">Add Game</button>
              </form>
            </div>

            <div class="admin-panel">
              <h4>Manage Existing Games</h4>

              <div class="admin-filters">
                <input type="search" id="game-search"
                      placeholder="Search games...">

                <select id="game-platform-filter">
                  <option value="">All Platforms</option>
                  <?php foreach ($platforms as $platform): ?>
                    <option value="<?= (int) $platform['platform_id'] ?>">
                      <?= htmlspecialchars($platform['platform_name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>

                <select id="game-status-filter">
                  <option value="">All Statuses</option>
                  <option value="active">Active</option>
                  <option value="inactive">Inactive</option>
                </select>
              </div>

              <div id="existing-games">
                <!-- Existing games will be loaded here. -->
              </div>
            </div>
          </section>

          <!-- TAG MANAGEMENT -->
          <section class="admin-section">
            <h3>Tag Management</h3>

            <div class="admin-panel">
              <h4>Add a Tag</h4>

              <form method="post" action="add-tag.php">
                <?= csrf_field() ?>
                <div class="field">
                  <label for="tag_name">Tag Name:</label>
                  <input type="text" id="tag_name" name="tag_name"
                        maxlength="50" required>
                </div>

                <div class="field">
                  <label for="tag_category">Category:</label>
                  <select id="tag_category" name="category" required>
                    <option value="">Select a category</option>
                    <?php foreach (TAG_CATEGORIES as $cat): ?>
                      <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <button type="submit" class="button add-button">Add Tag</button>
              </form>
            </div>

            <div class="admin-panel">
              <h4>Manage Existing Tags</h4>

              <div class="admin-filters">
                <input type="search" id="tag-search"
                      placeholder="Search tags...">

                <select id="tag-category-filter">
                  <option value="">All Categories</option>
                  <?php foreach (TAG_CATEGORIES as $cat): ?>
                    <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div id="existing-tags">
                <!-- Existing tags will be loaded here. -->
              </div>
            </div>
          </section>

          <!-- USER MANAGEMENT -->
          <section class="admin-section">
            <h3>User Management</h3>

            <div class="admin-panel">
              <h4>Manage User Accounts</h4>

              <div class="admin-filters">
                <input type="search" id="user-search"
                      placeholder="Search username or email...">

                <select id="user-role-filter">
                  <option value="">All Users</option>
                  <option value="user">Regular Users</option>
                  <option value="admin">Administrators</option>
                </select>
              </div>

              <div id="user-accounts">
                <!-- User accounts will be loaded here. -->
              </div>
            </div>
          </section>

          <!-- REQUEST MANAGEMENT -->
          <section class="admin-section">
            <h3>Request Management</h3>

            <div class="admin-panel">
              <h4>Review Game Requests</h4>

              <div class="admin-filters">
                <input type="search" id="request-search"
                      placeholder="Search game or username...">

                <select id="request-status-filter">
                  <option value="">All Requests</option>
                  <option value="Pending">Pending</option>
                  <option value="Approved">Approved</option>
                  <option value="Declined">Declined</option>
                </select>
              </div>

              <div id="user-requests">
                <!-- Game requests will be loaded here. -->
              </div>
            </div>
          </section>
        </section>
        <?php endif; ?>


      </section>

      <dialog class="delete-confirm" id="delete-confirm" closedby="any">
        <h2>Confirm Account Deletion</h2>
        <p>This permanently deletes your account, library, wishlist, and requests. Enter your password to confirm. This action cannot be undone.</p>

        <form method="post" action="delete-account.php">
          <?= csrf_field() ?>
          <div class="field">
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" placeholder="Enter your password to confirm"
                  autocomplete="current-password" required>
          </div>
          <button type="submit" class="button delete-button">Yes, Delete Account</button>
        </form>

        <form method="dialog">
          <button type="submit" class="button cancel-button">Cancel</button>
        </form>
      </dialog>

      <?php if (!empty($user['is_admin'])): ?>
        <dialog class="admin-panel edit-dialog" id="edit-game-dialog">
          <h4>Edit Game</h4>
          <form method="post" action="admin-game-update.php" id="edit-game-form">
            <?= csrf_field() ?>
            <input type="hidden" name="game_id" value="">

            <div class="field">
              <label for="edit_game_name">Game Name:</label>
              <input type="text" id="edit_game_name" name="game_name" maxlength="150" required>
            </div>

            <div class="field">
              <label for="edit_platform">Platform:</label>
              <select id="edit_platform" name="platform_id" required>
                <option value="">Select a platform</option>
                <?php foreach ($platforms as $platform): ?>
                  <option value="<?= (int) $platform['platform_id'] ?>">
                    <?= htmlspecialchars($platform['platform_name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="field">
              <label for="edit_description">Description:</label>
              <textarea id="edit_description" name="game_description"></textarea>
            </div>

            <div class="field">
              <label>Local Players:</label>
              <div class="field-row">
                <input type="number" name="number_players_local_min" min="0" max="255" placeholder="Minimum">
                <input type="number" name="number_players_local_max" min="0" max="255" placeholder="Maximum">
              </div>
              <small>Leave both blank if the game doesn't support this mode.</small>
            </div>

            <div class="field">
              <label>Online Players:</label>
              <div class="field-row">
                <input type="number" name="number_players_online_min" min="0" max="255" placeholder="Minimum">
                <input type="number" name="number_players_online_max" min="0" max="255" placeholder="Maximum">
              </div>
              <small>Leave both blank if the game doesn't support this mode.</small>
            </div>

            <?php require __DIR__ . '/includes/admin-tag-picker.php'; ?>

            <button type="submit" class="button save-account">Save Changes</button>
            <button type="button" class="button cancel-button" id="edit-cancel">Cancel</button>
          </form>
        </dialog>
        <?php endif; ?>

    </main>

  </div>

</body>
</html>
