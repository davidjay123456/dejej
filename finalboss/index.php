<?php
// index.php - Dongallo Rental Dashboard (PHP + PDO)
// Update DB credentials below.

$dbHost = 'localhost';
$dbName = 'dongallo';
$dbUser = 'root';
$dbPass = ''; // set your DB password

try {
    $pdo = new PDO("mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    echo "<h2>Database connection error</h2><pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
    exit;
}

/* Table/column assumptions:
 - room: room_id, room_number (or room), room_rate, status
 - tenant: tenant_id, name, phone
 - contract: contract_id, tenant_id, room_id, start_date, end_date, monthly_rent, status
 - payment: payment_id, contract_id, payment_method, payment_date, receipt
 - maintenance: maintenance_id, room_id, request_type, description
*/

// Fetch rooms
$rooms = $pdo->query("SELECT room_id, COALESCE(room_number, room) AS room_number, room_rate, status FROM room ORDER BY room_number ASC LIMIT 200")->fetchAll();

// Counts
$totalRooms = $pdo->query("SELECT COUNT(*) FROM room")->fetchColumn();
$occupiedRooms = $pdo->query("SELECT COUNT(*) FROM room WHERE status = 'occupied'")->fetchColumn();
$availableRooms = $pdo->query("SELECT COUNT(*) FROM room WHERE status = 'available'")->fetchColumn();

// Tenants
$tenants = $pdo->query("SELECT tenant_id, name, phone FROM tenant ORDER BY tenant_id DESC LIMIT 20")->fetchAll();

// Payments
$payments = $pdo->query("
    SELECT p.payment_id, p.receipt, p.contract_id, p.payment_method, DATE(p.payment_date) AS payment_date,
           c.room_id, c.tenant_id
    FROM payment p
    LEFT JOIN contract c ON p.contract_id = c.contract_id
    ORDER BY p.payment_date DESC
    LIMIT 15
")->fetchAll();

// Maintenance
$maintenance = $pdo->query("SELECT m.maintenance_id, m.room_id, COALESCE(m.request_type, '') AS request_type, COALESCE(m.description, '') AS description FROM maintenance m ORDER BY m.maintenance_id DESC LIMIT 30")->fetchAll();

$roomCache = [];
function getRoomNumber($pdo, &$roomCache, $room_id) {
    if ($room_id === null) return '—';
    if (isset($roomCache[$room_id])) return $roomCache[$room_id];
    $stmt = $pdo->prepare("SELECT COALESCE(room_number, room) AS room_number FROM room WHERE room_id = ? LIMIT 1");
    $stmt->execute([$room_id]);
    $r = $stmt->fetch();
    $roomCache[$room_id] = $r ? $r['room_number'] : '—';
    return $roomCache[$room_id];
}

function formatPHP($amount) {
    if ($amount === null || $amount === '') return '—';
    return '₱' . number_format((float)$amount, 2);
}

?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Dongallo Rental — Dashboard</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <header>
    <div class="brand">
      <div class="logo">DR</div>
      <div>
        <h1 class="header-title">Dongallo Rental</h1>
        <p class="header-lead">Dashboard — rooms, tenants, contracts, payments, maintenance</p>
      </div>
    </div>
    <div style="text-align:right"><div class="pill">Admin</div></div>
  </header>

  <main>
    <div class="grid">
      <div class="card span-4">
        <h2 style="margin:0 0 8px">Overview</h2>
        <div class="stats">
          <div class="stat">
            <h3><?php echo (int)$totalRooms; ?></h3>
            <p>Total Rooms</p>
          </div>
          <div class="stat">
            <h3><?php echo (int)$occupiedRooms; ?></h3>
            <p>Occupied</p>
          </div>
          <div class="stat">
            <h3><?php echo (int)$availableRooms; ?></h3>
            <p>Available</p>
          </div>
        </div>
      </div>

      <div class="card span-8">
        <h2 style="margin:0 0 8px">Recent Payments</h2>
        <table class="table">
          <thead>
            <tr><th>Receipt</th><th>Contract</th><th>Method</th><th>Date</th></tr>
          </thead>
          <tbody>
            <?php foreach ($payments as $p):
                $receipt = htmlspecialchars($p['receipt'] ?? ('#'.$p['payment_id']));
                $method = htmlspecialchars($p['payment_method'] ?? '—');
                $date = htmlspecialchars($p['payment_date'] ?? '—');
                $contract_id = (int)($p['contract_id'] ?? 0);
            ?>
              <tr>
                <td><?php echo $receipt; ?></td>
                <td><?php echo $contract_id ? $contract_id : '—'; ?></td>
                <td><?php echo $method; ?></td>
                <td><?php echo $date; ?></td>
              </tr>
            <?php endforeach; if (empty($payments)): ?>
              <tr><td colspan="4">No payments found.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <div class="card span-8">
        <h2 style="margin:0 0 8px">Rooms</h2>
        <table class="table">
          <thead><tr><th>Room #</th><th>Rate (PHP)</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($rooms as $r): ?>
            <tr>
              <td><?php echo htmlspecialchars($r['room_number']); ?></td>
              <td><?php echo formatPHP($r['room_rate']); ?></td>
              <td><span class="pill"><?php echo htmlspecialchars($r['status']); ?></span></td>
            </tr>
            <?php endforeach; if (empty($rooms)): ?>
              <tr><td colspan="3">No rooms found.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <div class="card span-4">
        <h2 style="margin:0 0 8px">Tenants</h2>
        <table class="table">
          <thead><tr><th>Name</th><th>Phone</th></tr></thead>
          <tbody>
            <?php foreach ($tenants as $t): ?>
              <tr><td><?php echo htmlspecialchars($t['name']); ?></td><td><?php echo htmlspecialchars($t['phone'] ?? '—'); ?></td></tr>
            <?php endforeach; if (empty($tenants)): ?>
              <tr><td colspan="2">No tenants found.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <div class="card span-12">
        <h2 style="margin:0 0 8px">Maintenance Requests</h2>
        <table class="table">
          <thead><tr><th>Room</th><th>Type</th><th>Description</th></tr></thead>
          <tbody>
            <?php foreach ($maintenance as $m):
                $roomno = htmlspecialchars(getRoomNumber($pdo, $roomCache, $m['room_id']));
            ?>
              <tr>
                <td><?php echo $roomno; ?></td>
                <td><?php echo htmlspecialchars($m['request_type']); ?></td>
                <td><?php echo htmlspecialchars($m['description']); ?></td>
              </tr>
            <?php endforeach; if (empty($maintenance)): ?>
              <tr><td colspan="3">No maintenance requests.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>

  <footer class="site-footer">
    This dashboard reads directly from the database tables. If column names differ, update the SELECT queries near the top of this file.
  </footer>
</body>
</html>
