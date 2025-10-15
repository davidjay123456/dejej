<?php
session_start();
include('db_connect.php');

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_maintenance.php");
    exit();
}

// Update request status if action triggered
if (isset($_GET['update']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $new_status = $_GET['update'] === 'complete' ? 'completed' : 'pending';
    $conn->query("UPDATE maintenance SET status='$new_status' WHERE maintenance_id=$id");
    header("Location: admin_maintenance.php");
    exit();
}

// Fetch all maintenance requests
$sql = "
    SELECT m.maintenance_id, m.request_type, m.description, m.status,
           r.room_number, t.name AS tenant_name
    FROM maintenance m
    INNER JOIN room r ON m.room_id = r.room_id
    INNER JOIN contract c ON m.contract_id = c.contract_id
    INNER JOIN tenant t ON c.tenant_id = t.tenant_id
    ORDER BY m.maintenance_id DESC
";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Maintenance | Don Gallo Apartment</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<div class="header">
    <h1>Maintenance Requests</h1>
    <div class="header-buttons">
        <a href="admin_dashboard.php" class="btn-dashboard">← Back to Dashboard</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</div>

<div class="container">
    <h2>🛠️ All Maintenance Requests</h2>

    <?php if ($result->num_rows > 0): ?>
    <table>
        <tr>
            <th>ID</th>
            <th>Tenant</th>
            <th>Room</th>
            <th>Request Type</th>
            <th>Description</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
        <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?php echo $row['maintenance_id']; ?></td>
            <td><?php echo htmlspecialchars($row['tenant_name']); ?></td>
            <td><?php echo htmlspecialchars($row['room_number']); ?></td>
            <td><?php echo htmlspecialchars($row['request_type']); ?></td>
            <td><?php echo htmlspecialchars($row['description']); ?></td>
            <td>
                <span class="status <?php echo $row['status']; ?>">
                    <?php echo ucfirst($row['status']); ?>
                </span>
            </td>
            <td>
                <?php if ($row['status'] == 'pending'): ?>
                    <a href="?update=complete&id=<?php echo $row['maintenance_id']; ?>" class="btn-complete">Mark as Done</a>
                <?php else: ?>
                    <a href="?update=pending&id=<?php echo $row['maintenance_id']; ?>" class="btn-pending">Set Pending</a>
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
    <?php else: ?>
        <p>No maintenance requests found.</p>
    <?php endif; ?>
</div>

</body>
</html>
