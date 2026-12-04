<?php
require __DIR__ . '/includes/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email       = trim($_POST['email'] ?? '');
    $password    = $_POST['password'] ?? '';
    $confirm     = $_POST['confirm-password'] ?? '';
    $username    = trim($_POST['username'] ?? '');
    $displayName = trim($_POST['display-name'] ?? '');

    if ($email === '' || $password === '' || $confirm === '' || $username === '') {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
        $error = 'Username must be 3-30 characters: letters, numbers, and underscores.';
    } elseif (strlen($displayName) > 50) {
        $error = 'Display name must be 50 characters or fewer.';
    }

    if ($error === '') {
        $stmt = $pdo->prepare('SELECT username, email FROM Users WHERE username = ? OR email = ?');
        $stmt->execute([$username, $email]);
        $existing = $stmt->fetch();

        if ($existing) {
            if (strcasecmp($existing['username'], $username) === 0) {
                $error = 'That username is already taken.';
            } else {
                $error = 'An account with that email already exists.';
            }
        }
    }

    if ($error === '') {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO Users (username, display_name, email, password_hash) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                $username,
                $displayName === '' ? null : $displayName,
                $email,
                $hash,
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $error = 'That username or email is already taken.';
            } else {
                throw $e;
            }
        }

        if ($error === '') {
            header('Location: login.php?registered=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create an account - Backtrack</title>
  <link rel="icon" type="image/png" href="../images/flavicon.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500&family=Oxanium:wght@500&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../css/base.css">
  <link rel="stylesheet" href="../css/login.css">
  <script src="../js/login.js" defer></script>
</head>
<body>

  <div class="login-page">

    <main class="login-main">
      <header>
        <p class="wordmark">Backtrack</p>
      </header>

      <section class="login-card">
        <h1>Welcome!</h1>
        <p class="login-intro">Please enter account creation details</p>

        <form class="login-form" action="create.php" method="post">
          <div class="field">
            <input type="email" id="email" name="email" placeholder="Email" aria-label="Email" autocomplete="email" required>
          </div>

          <div class="field">
            <input type="password" id="password" name="password" placeholder="Password" aria-label="Password" autocomplete="new-password" required>
          </div>

          <div class="field">
            <input type="password" id="confirm-password" name="confirm-password" placeholder="Re-Type Password" aria-label="Re-Type Password" autocomplete="new-password" required>
          </div>

          <div class="field">
            <input type="text" id="username" name="username" placeholder="Username" aria-label="Username" autocomplete="username" required>
          </div>

          <div class="field">
            <input type="text" id="display-name" name="display-name" placeholder="Display Name" aria-label="Display Name" autocomplete="nickname">
          </div>

          <?php if ($error !== ''): ?>
            <p class="form-error" role="alert"><?= htmlspecialchars($error) ?></p>
          <?php endif; ?>

          <button type="submit" class="button create-account">Create an account</button>
        </form>

        <p class="forgot-password">Already have an account? <a href="login.php">Log in</a></p>
      </section>
    </main>

    <section class="blurb">
      <h2>All your games. One place.</h2>
      <p>
        Keep track of the games you own, the ones you're playing,
        the ones you've beaten, and the ones still on your wishlist.
        Your entire gaming backlog, organized in one convenient place.
      </p>
    </section>

    <div class="game-art" aria-hidden="true"></div>

  </div>

</body>
</html>