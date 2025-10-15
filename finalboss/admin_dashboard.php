<?php
session_start();
include('db_connect.php');

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_dashboard.php");
    exit();
}

// Fetch summary counts
$tenant_count = $conn->query("SELECT COUNT(*) AS total FROM tenant")->fetch_assoc()['total'];
$room_count = $conn->query("SELECT COUNT(*) AS total FROM room")->fetch_assoc()['total'];
$contract_count = $conn->query("SELECT COUNT(*) AS total FROM contract")->fetch_assoc()['total'];
$maintenance_count = $conn->query("SELECT COUNT(*) AS total FROM maintenance")->fetch_assoc()['total'];
$active_contracts = $conn->query("SELECT COUNT(*) AS total FROM contract WHERE status='active'")->fetch_assoc()['total'];

// Fetch latest tenants
$latest_tenants = $conn->query("SELECT name, email, phone FROM tenant ORDER BY tenant_id DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Don Gallo Apartment</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<div class="header">
    <h1>Admin Dashboard - Don Gallo Apartment</h1>
    <div class="header-buttons">
        <a href="admin_maintenance.php" class="btn-maintenance">View Maintenance Requests</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</div>
<div class="container">
    <div class="dashboard">
        <div class="card">
            <h2><?php echo $tenant_count; ?></h2>
            <p>Total Tenants</p>
        </div>
        <div class="card">
            <h2><?php echo $room_count; ?></h2>
            <p>Total Rooms</p>
        </div>
        <div class="card">
            <h2><?php echo $contract_count; ?></h2>
            <p>Total Contracts</p>
        </div>
        <div class="card">
            <h2><?php echo $active_contracts; ?></h2>
            <p>Active Contracts</p>
        </div>
        <div class="card">
            <h2><?php echo $maintenance_count; ?></h2>
            <p>Maintenance Requests</p>
        </div>
    </div>

    <div class="table-section">
        <h3>Recent Tenants</h3>
        <table>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
            </tr>
            <?php while($row = $latest_tenants->fetch_assoc()): ?>
            <tr>
                <td><?php echo $row['name']; ?></td>
                <td><?php echo $row['email']; ?></td>
                <td><?php echo $row['phone']; ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>

</body>
</html>
