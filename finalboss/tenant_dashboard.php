<?php
// tenant_dashboard.php
// Tenant landing/dashboard page for Dongallo Rental
// Save as tenant_dashboard.php and put in same folder as login.php, logout.php, index.php
// Update DB credentials if needed.

session_start();

// Require login
if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

// Create CSRF token if not present (used by logout form)
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
}

// DB config
$dbHost = 'localhost';
$dbName = 'dongallorental';
$dbUser = 'root';
$dbPass = ''; // set your DB password

try {
    $pdo = new PDO("mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    echo "<h2>Database error</h2><p>Unable to connect to database. Please check configuration.</p>";
    exit;
}

// Determine tenant identity.
// The session created at login stores: $_SESSION['user']['id'] (could be user_id, tenant_id, admin_id)
// and $_SESSION['user']['role'] (optional).
$userSess = $_SESSION['user'];
$userId = $userSess['id'] ?? null;
$userRole = $userSess['role'] ?? null;

// Attempt to resolve tenant record in several possible ways.
// 1) If role indicates tenant and id is tenant_id -> use it
// 2) If there is a user_id mapping in tenant table -> find tenant by user_id
// 3) If session username/email matches tenant.email or tenant.username -> find by that
$tenant = null;

if ($userRole === 'tenant' && is_numeric($userId)) {
    $stmt = $pdo->prepare("SELECT * FROM tenant WHERE tenant_id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $tenant = $stmt->fetch();
}

if (!$tenant && is_numeric($userId)) {
    // try mapping by user_id column (common when using separate user/auth table)
    $stmt = $pdo->prepare("SELECT * FROM tenant WHERE user_id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $tenant = $stmt->fetch();
}

if (!$tenant && !empty($userSess['username'])) {
    $stmt = $pdo->prepare("SELECT * FROM tenant WHERE username = ? OR email = ? LIMIT 1");
    $stmt->execute([$userSess['username'], $userSess['username']]);
    $tenant = $stmt->fetch();
}

// If still not found, try to find any tenant that matches an email in session
if (!$tenant && !empty($userSess['email'])) {
    $stmt = $pdo->prepare("SELECT * FROM tenant WHERE email = ? LIMIT 1");
    $stmt->execute([$userSess['email']]);
    $tenant = $stmt->fetch();
}

// If still no tenant, show friendly message
if (!$tenant) {
    echo "<!doctype html><html><head><meta charset='utf-8'><title>Tenant dashboard</title><link rel='stylesheet' href='tenant.css'></head><body>";
    echo "<main class='t-root'><div class='t-card'><h1>Tenant dashboard</h1><p class='muted'>We couldn't find a tenant profile for your account. Please contact the admin.</p>";
    echo "<p><a href='index.php'>Back to home</a></p></div></main></body></html>";
    exit;
}

// At this point we have $tenant array. Get tenant_id
$tenantId = (int)($tenant['tenant_id'] ?? $tenant['id'] ?? 0);

// Helper: escape output
function e($v){ return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

// Fetch active contracts for this tenant
$stmt = $pdo->prepare("
    SELECT c.contract_id, c.room_id, c.start_date, c.end_date, c.monthly_rent, c.status,
           r.room_number, r.room_rate
    FROM contract c
    LEFT JOIN room r ON c.room_id = r.room_id
    WHERE c.tenant_id = ?
    ORDER BY c.start_date DESC
    LIMIT 10
");
$stmt->execute([$tenantId]);
$contracts = $stmt->fetchAll();

// Fetch recent payments (limit 10) for this tenant (via contract->payment)
$stmt = $pdo->prepare("
    SELECT p.payment_id, p.receipt, p.payment_method, p.payment_date, p.amount, p.contract_id
    FROM payment p
    JOIN contract c ON p.contract_id = c.contract_id
    WHERE c.tenant_id = ?
    ORDER BY p.payment_date DESC
    LIMIT 10
");
$stmt->execute([$tenantId]);
$payments = $stmt->fetchAll();

// Fetch maintenance requests filed by this tenant (if maintenance has contract_id) OR by room/tenant
$stmt = $pdo->prepare("
    SELECT m.maintenance_id, m.room_id, m.request_type, m.description, m.status, m.created_at
    FROM maintenance m
    LEFT JOIN contract c ON m.contract_id = c.contract_id
    WHERE (c.tenant_id = ?) OR (m.tenant_id = ?)
    ORDER BY m.created_at DESC
    LIMIT 10
");
$stmt->execute([$tenantId, $tenantId]);
$maintenance = $stmt->fetchAll();

// Quick derived status: current active contract (first with status 'active' or dates)
$activeContract = null;
foreach ($contracts as $c) {
    if (isset($c['status']) && strtolower($c['status']) === 'active') { $activeContract = $c; break; }
}
if (!$activeContract && !empty($contracts)) {
    // fallback: pick the most recent contract whose end_date is >= today
    $today = date('Y-m-d');
    foreach ($contracts as $c) {
        if (!empty($c['end_date']) && $c['end_date'] >= $today) { $activeContract = $c; break; }
    }
}

// Simple currency formatter
function formatPHP($v){ return $v === null || $v === '' ? '—' : '₱' . number_format((float)$v, 2); }

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>My Dashboard — Dongallo Rental</title>
  <link rel="stylesheet" href="tenant.css">
</head>
<body>
  <header class="t-header">
    <div class="brand">
      <div class="logo">DR</div>
      <div>
        <h1 class="h-title">My Dashboard</h1>
        <div class="muted small">Welcome, <?php echo e($tenant['name'] ?? $tenant['username'] ?? 'Tenant'); ?></div>
      </div>
    </div>

    <div class="actions">
      <a href="index.php" class="btn btn-ghost">Home</a>

      <!-- Logout form (POST) -->
      <form method="post" action="logout.php" class="logout-form" style="display:inline;">
        <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION['csrf_token']); ?>">
        <button type="submit" class="btn btn-ghost">Sign out</button>
      </form>
    </div>
  </header>

  <main class="t-root">
    <div class="t-card t-grid">
      <section class="card card-compact">
        <h2>Account</h2>
        <p><strong>Name:</strong> <?php echo e($tenant['name'] ?? $tenant['username'] ?? '—'); ?></p>
        <p><strong>Phone:</strong> <?php echo e($tenant['phone'] ?? '—'); ?></p>
        <p><strong>Email:</strong> <?php echo e($tenant['email'] ?? '—'); ?></p>
      </section>

      <section class="card card-compact">
        <h2>Current Room</h2>
        <?php if ($activeContract): ?>
          <p><strong>Room:</strong> <?php echo e($activeContract['room_number'] ?? ('#' . ($activeContract['room_id'] ?? '—'))); ?></p>
          <p><strong>Monthly Rent:</strong> <?php echo formatPHP($activeContract['monthly_rent'] ?? $activeContract['room_rate'] ?? null); ?></p>
          <p><strong>Contract period:</strong>
            <?php echo e($activeContract['start_date'] ?? '—'); ?> — <?php echo e($activeContract['end_date'] ?? '—'); ?></p>
          <p><strong>Status:</strong> <?php echo e($activeContract['status'] ?? '—'); ?></p>
        <?php else: ?>
          <p class="muted">No active contract found.</p>
        <?php endif; ?>
      </section>

      <section class="card span-full">
        <h2>Recent Payments</h2>
        <?php if (!empty($payments)): ?>
          <table class="table">
            <thead><tr><th>Receipt</th><th>Contract</th><th>Amount</th><th>Method</th><th>Date</th></tr></thead>
            <tbody>
              <?php foreach ($payments as $p): ?>
                <tr>
                  <td><?php echo e($p['receipt'] ?? ('#' . $p['payment_id'])); ?></td>
                  <td><?php echo e($p['contract_id'] ?? '—'); ?></td>
                  <td><?php echo formatPHP($p['amount'] ?? null); ?></td>
                  <td><?php echo e($p['payment_method'] ?? '—'); ?></td>
                  <td><?php echo e($p['payment_date'] ?? '—'); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php else: ?>
          <p class="muted">No payments found.</p>
        <?php endif; ?>
      </section>

      <section class="card span-full">
        <h2>Maintenance Requests</h2>
        <?php if (!empty($maintenance)): ?>
          <table class="table">
            <thead><tr><th>Room</th><th>Type</th><th>Description</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
              <?php foreach ($maintenance as $m): ?>
                <tr>
                  <td><?php echo e($m['room_id'] ? ('#' . $m['room_id']) : '—'); ?></td>
                  <td><?php echo e($m['request_type'] ?? '—'); ?></td>
                  <td><?php echo e($m['description'] ?? '—'); ?></td>
                  <td><?php echo e($m['status'] ?? '—'); ?></td>
                  <td><?php echo e($m['created_at'] ?? '—'); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php else: ?>
          <p class="muted">No maintenance requests found.</p>
        <?php endif; ?>
      </section>

    </div>
  </main>

  <footer class="t-footer muted">Dongallo Rental — Tenant dashboard</footer>
</body>
</html>
