<?php
// login.php
// Simple login page using PDO and PHP sessions.
// - Update DB credentials below
// - Adjust table/column names if your SQL uses different names
// - Assumes passwords in DB are hashed (password_hash). If not, you'll need to migrate.

session_start();

// If already logged in, redirect to dashboard
if (!empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$dbHost = 'localhost';
$dbName = 'dongallo';
$dbUser = 'root';
$dbPass = ''; // <- set DB password

// Connection
try {
    $pdo = new PDO("mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    // If DB is unavailable, show friendly message
    $dbError = "Database connection failed. Check configuration.";
    // In production, avoid exposing $e->getMessage()
}

$errors = [];
$username = '';

// Simple CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Basic input retrieval
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $token = $_POST['csrf_token'] ?? '';

    // Validate CSRF
    if (!$token || !hash_equals($_SESSION['csrf_token'], $token)) {
        $errors[] = 'Invalid form submission. Please try again.';
    }

    if ($username === '') {
        $errors[] = 'Please enter username.';
    }
    if ($password === '') {
        $errors[] = 'Please enter password.';
    }

    if (empty($errors)) {
        // NOTE: Adjust the query/table/column names to match your database.
        // Common tables: 'admin' or 'user'. Columns: 'username', 'password' (hashed).
        $sql = "SELECT * FROM `admin` WHERE username = :username LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();

        // If not found in admin, try user table (optional)
        if (!$user) {
            $sql2 = "SELECT * FROM `user` WHERE username = :username LIMIT 1";
            $stmt2 = $pdo->prepare($sql2);
            $stmt2->execute([':username' => $username]);
            $user = $stmt2->fetch();
        }

        if (!$user) {
            $errors[] = 'Username or password is incorrect.';
        } else {
            // Assuming password column name is 'password' and it's hashed with password_hash()
            $hashed = $user['password'] ?? '';
            if ($hashed && password_verify($password, $hashed)) {
                // Successful login
                session_regenerate_id(true);
                // Save minimal user info into session
                $_SESSION['user'] = [
                    'id' => $user['id'] ?? $user['admin_id'] ?? $user['user_id'] ?? null,
                    'username' => $user['username'] ?? $user['email'] ?? $username,
                    'role' => $user['role'] ?? ($user['is_admin'] ?? 'admin'),
                ];
                // Optionally unset CSRF token to require a fresh one after login
                unset($_SESSION['csrf_token']);
                header('Location: index.php');
                exit;
            } else {
                $errors[] = 'Username or password is incorrect.';
            }
        }
    }
}

// Helper to escape output
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Login — Dongallo Rental</title>
  <link rel="stylesheet" href="login.css">
</head>
<body>
  <main class="login-root">
    <div class="login-card">
      <div class="logo">DR</div>
      <h1 class="title">Sign in</h1>
      <p class="subtitle">Enter your credentials to access the dashboard.</p>

      <?php if (!empty($dbError)): ?>
        <div class="alert alert-error"><?php echo e($dbError); ?></div>
      <?php endif; ?>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
          <ul class="err-list">
            <?php foreach ($errors as $err): ?>
              <li><?php echo e($err); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" class="login-form" autocomplete="off" novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION['csrf_token']); ?>">

        <label class="field">
          <span class="field-label">Username</span>
          <input name="username" type="text" value="<?php echo e($username); ?>" required autofocus />
        </label>

        <label class="field">
          <span class="field-label">Password</span>
          <input name="password" type="password" required />
        </label>

        <button type="submit" class="btn">Sign in</button>
      </form>

      <div class="meta muted">
        Forgot your password? Talk to the admin to reset it.
      </div>
    </div>
  </main>
</body>
</html>
