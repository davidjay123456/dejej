// If already logged in, show message + logout button on this page (no immediate redirect)
if (!empty($_SESSION['user'])) {
    // ensure CSRF token exists for the logout form
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }

    // short info about the logged-in user
    $currentUserDisplay = htmlspecialchars($_SESSION['user']['username'] ?? 'user', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    // show a minimal logged-in UI and stop processing the rest of the login form
    echo <<<HTML
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Already signed in — Dongallo Rental</title>
  <link rel="stylesheet" href="login.css">
</head>
<body>
  <main class="login-root">
    <div class="login-card">
      <div class="logo">DR</div>
      <h1 class="title">You're signed in</h1>
      <p class="subtitle">Signed in as <strong>{$currentUserDisplay}</strong></p>

      <form method="post" action="logout.php" style="margin-top:12px">
        <input type="hidden" name="csrf_token" value="{$_SESSION['csrf_token']}">
        <button type="submit" class="btn logout-btn">Sign out</button>
      </form>

      <p class="meta" style="margin-top:14px">
        Or go back to the <a href="index.php">dashboard</a>.
      </p>
    </div>
  </main>
</body>
</html>
HTML;
    exit;
}
