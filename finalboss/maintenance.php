<?php
session_start();

// Database connection
$servername = "localhost";
$username = "root"; // change if needed
$password = "";     // change if needed
$database = "dongallo";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Verify tenant access
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'tenant') {
    header("Location: login.php");
    exit();
}

// Get tenant info
$user_id = $_SESSION['user_id'];
$tenantQuery = $conn->query("SELECT * FROM tenant WHERE user_id = '$user_id' LIMIT 1");
$tenant = $tenantQuery->fetch_assoc();
$tenant_id = $tenant['tenant_id'];

// Get tenant’s contract and room
$contractQuery = "
    SELECT contract.contract_id, contract.room_id, room.room_number
    FROM contract
    JOIN room ON contract.room_id = room.room_id
    WHERE contract.tenant_id = '$tenant_id' AND contract.status = 'active'
    LIMIT 1
";
$contract = $conn->query($contractQuery)->fetch_assoc();

$success = "";
$error = "";

// Handle new maintenance request submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['request_type'])) {
    $request_type = mysqli_real_escape_string($conn, $_POST['request_type']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);

    if ($contract) {
        $room_id = $contract['room_id'];
        $contract_id = $contract['contract_id'];

        $insert = "INSERT INTO maintenance (room_id, contract_id, request_type, description)
                   VALUES ('$room_id', '$contract_id', '$request_type', '$description')";

        if ($conn->query($insert)) {
            $success = "Maintenance request submitted successfully!";
        } else {
            $error = "Error submitting request: " . $conn->error;
        }
    } else {
        $error = "You must have an active contract to request maintenance.";
    }
}

// Fetch all maintenance requests for this tenant
$maintenanceQuery = "
    SELECT m.*, r.room_number
    FROM maintenance m
    JOIN room r ON m.room_id = r.room_id
    JOIN contract c ON m.contract_id = c.contract_id
    WHERE c.tenant_id = '$tenant_id'
    ORDER BY m.maintenance_id DESC
";
$requests = $conn->query($maintenanceQuery);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance Requests - Don Gallo Apartment Rental</title>
    <link rel="stylesheet" href="maintenance.css">
</head>
<body>
    <header>
        <h1>Maintenance Requests</h1>
        <p>Welcome, <?php echo htmlspecialchars($tenant['name']); ?>!</p>
        <nav>
            <a href="tenant_dashboard.php">Dashboard</a>
            <a href="logout.php" class="logout-btn">Logout</a>
        </nav>
    </header>

    <main>
        <section class="form-section">
            <h2>Submit Maintenance Request</h2>
            <?php 
            if ($success) echo "<p class='success'>$success</p>";
            if ($error) echo "<p class='error'>$error</p>";
            ?>
            <form method="POST" action="">
                <label>Request Type:</label><br>
                <input type="text" name="request_type" placeholder="e.g. Plumbing, Electrical, etc." required><br>
                <label>Description:</label><br>
                <textarea name="description" rows="4" placeholder="Describe the issue..." required></textarea><br>
                <button type="submit">Submit Request</button>
            </form>
        </section>

        <section class="history">
            <h2>Your Maintenance Requests</h2>
            <?php if ($requests->num_rows > 0) { ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Room</th>
                        <th>Type</th>
                        <th>Description</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $requests->fetch_assoc()) { ?>
                    <tr>
                        <td><?php echo $row['maintenance_id']; ?></td>
                        <td><?php echo htmlspecialchars($row['room_number']); ?></td>
                        <td><?php echo htmlspecialchars($row['request_type']); ?></td>
                        <td><?php echo htmlspecialchars($row['description']); ?></td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
            <?php } else { ?>
                <p>No maintenance requests found.</p>
            <?php } ?>
        </section>
    </main>

    <footer>
        <p>&copy; <?php echo date("Y"); ?> Don Gallo Apartment Rental System</p>
    </footer>
</body>
</html>
