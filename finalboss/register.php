<?php
// register.php
// Simple registration page using PDO. Stores users in `user` table.
// Required columns in `user` table (recommended): user_id (PK), username (unique), password, name, email (unique), phone, created_at

session_start();

// If already logged in, show small notice and option to go to dashboard or logout
if (!empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

// DB config — update these
$dbHost = 'localhost';
$dbName = 'dongallo';
$dbUser = 'root';
$dbPass = ''; // set your DB password

$errors = [];
$success = null;
$old = ['username'=>'', 'name'=>'', 'email'=>'', 'phone'=>''];

try {
    $pdo = new PDO("mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    // Friendly DB error
    $errors[] = "Cannot connect to database. Please check configuration.";
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
}

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors)) {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], (string)$token)) {
        $errors[] = 'Invalid form submission. Please try again.';
    }

    // Collect + sanitize
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $password2 = (string)($_POST['password2'] ?? '');
    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));

    $old = ['username'=>$username, 'name'=>$name, 'email'=>$email, 'phone'=>$phone];

    // Basic validations
    if ($username === '' || !preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $username)) {
        $errors[] = 'Username required (3-40 chars; letters, numbers, underscore, dot, hyphen allowed).';
    }
    if ($name === '' || mb_strlen($name) < 2) {
        $errors[] = 'Please enter your full name.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }
    if ($password === '' || strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }
    if ($password !== $password2) {
        $errors[] = 'Passwords do not match.';
    }
    // Optional phone validation
    if ($phone !== '' && !preg_match('/^[0-9+\-\s]{6,20}$/', $phone)) {
        $errors[] = 'Phone number seems invalid.';
    }

    // Only proceed if no validation errors
    if (empty($errors)) {
        try {
            // Check existing username or email
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM `user` WHERE username = :username OR email = :email");
            $stmt->execute([':username' => $username, ':email' => $email]);
            $count = (int)$stmt->fetchColumn();
            if ($count > 0) {
                // Determine which one exists for clearer message
                $stmt2 = $pdo->prepare("SELECT username, email FROM `user` WHERE username = :username OR email = :email LIMIT 1");
                $stmt2->execute([':username' => $username, ':email' => $email]);
                $row = $stmt2->fetch();
                if ($row && $row['username'] === $username) {
                    $errors[] = 'Username already taken. Choose another.';
                } else {
                    $errors[] = 'Email already registered. Try login or use another email.';
                }
            } else {
                // Hash password
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                // Insert user
                $ins = $pdo->prepare("INSERT INTO `user` (username, password, name, email, phone, created_at) VALUES (:username, :password, :name, :email, :phone, NOW())");
                $ins->execute([
                    ':username' => $username,
                    ':password' => $hashed,
                    ':name' => $name,
                    ':email' => $email,
                    ':phone' => $phone ?: null,
                ]);
                $success = 'Registration successful. You can now sign in.';
                // Optionally redirect to login after short time
                // header('Location: login.php?registered=1'); exit;
            }
        } catch (Exception $e) {
            $errors[] = 'An error occurred while creating your account. Try again later.';
        }
    }
}

// simple esc helper
function e($v){ return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Register — Dongallo Rental</title>
  <link rel="stylesheet" href="register.css">
</head>
<body>
  <main class="reg-root">
    <div class="reg-card">
      <div class="logo">DR</div>
      <h1 class="title">Create an account</h1>
      <p class="subtitle">Register to manage your rentals and payments.</p>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
          <ul class="err-list">
            <?php foreach ($errors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <?php if ($success): ?>
        <div class="alert alert-success"><?php echo e($success); ?> <a href="login.php">Sign in</a></div>
      <?php endif; ?>

      <form method="post" class="reg-form" autocomplete="off" novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION['csrf_token']); ?>">

        <label class="field"><span class="label">Username</span>
          <input name="username" type="text" required value="<?php echo e($old['username']); ?>">
        </label>

        <label class="field"><span class="label">Full name</span>
          <input name="name" type="text" required value="<?php echo e($old['name']); ?>">
        </label>

        <label class="field"><span class="label">Email</span>
          <input name="email" type="email" required value="<?php echo e($old['email']); ?>">
        </label>

        <label class="field"><span class="label">Phone (optional)</span>
          <input name="phone" type="text" value="<?php echo e($old['phone']); ?>">
        </label>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
          <label class="field"><span class="label">Password</span>
            <input name="password" type="password" required>
          </label>
          <label class="field"><span class="label">Confirm</span>
            <input name="password2" type="password" required>
          </label>
        </div>

        <button type="submit" class="btn">Create account</button>
      </form>

      <p class="meta">Already have an account? <a href="login.php">Sign in</a>.</p>
    </div>
  </main>
</body>
</html>
