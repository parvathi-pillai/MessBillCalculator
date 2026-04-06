<?php
session_start();
include("server.php");

// Ensure admin is logged in
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}

// Get selected month (default to current month if not provided)
$selected_month = isset($_GET['month']) ? mysqli_real_escape_string($conn, $_GET['month']) : date('Y-m');

// Handle fee status update with prepared statements
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['user_id']) && isset($_POST['payment_status'])) {
    $user_id = $_POST['user_id'];
    $payment_status = $_POST['payment_status'];

    $stmt = $conn->prepare("UPDATE mess_fees SET payment_status = ? WHERE user_id = ? AND month_year = ?");
    $stmt->bind_param("sis", $payment_status, $user_id, $selected_month); // s: string, i: integer, s: string

    if ($stmt->execute()) {
        echo "<script>alert('Payment status updated successfully!'); window.location.href='mark_fee_status.php?month=" . urlencode($selected_month) . "';</script>";
    } else {
        echo "<script>alert('Error updating payment status: " . $stmt->error . "');</script>";
    }
    $stmt->close();
}

// Fetch mess fees for all users with prepared statement
$stmt = $conn->prepare("SELECT users.id, users.username, mess_fees.month_year, mess_fees.total_fee, mess_fees.payment_status 
                        FROM users 
                        LEFT JOIN mess_fees 
                        ON users.id = mess_fees.user_id 
                        WHERE mess_fees.month_year = ? 
                        ORDER BY users.id");
$stmt->bind_param("s", $selected_month);
$stmt->execute();
$result = $stmt->get_result();

if (!$result) {
    die("Error fetching mess fees: " . $conn->error);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Mark Fee Status</title>
    <link rel="stylesheet" type="text/css" href="style.css?v=<?php echo time(); ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        /* Ensure buttons and status are styled consistently */
        .btn-paid {
            background: linear-gradient(135deg, #28A745 0%, #34C759 100%);
            margin-right: 5px;
        }
        .btn-unpaid {
            background: linear-gradient(135deg, #DC3545 0%, #F16A7A 100%);
        }
        .btn-paid:hover {
            background: linear-gradient(135deg, #218838 0%, #28A745 100%);
        }
        .btn-unpaid:hover {
            background: linear-gradient(135deg, #C82333 0%, #DC3545 100%);
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>Mark Fee Status for <?php echo date('F Y', strtotime($selected_month)); ?></h2>
    </div>

    <form method="GET">
        <div class="input-group">
            <label>Select Month:</label>
            <input type="month" name="month" value="<?php echo htmlspecialchars($selected_month); ?>" required>
            <button type="submit" class="btn">View</button>
        </div>
    </form>

    <table>
        <tr>
            <th>ID</th>
            <th>Username</th>
            <th>Month</th>
            <th>Total Mess Fee (₹)</th>
            <th>Payment Status</th>
            <th>Action</th>
        </tr>
        <?php 
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) { 
                $payment_status = $row['payment_status'] ?? 'Unpaid'; // Default to 'Unpaid' if null
                $status_class = ($payment_status === 'Paid') ? 'status-paid' : 'status-unpaid';
        ?>
        <tr>
            <td><?php echo htmlspecialchars($row['id']); ?></td>
            <td><?php echo htmlspecialchars($row['username']); ?></td>
            <td><?php echo htmlspecialchars($row['month_year']); ?></td>
            <td>₹<?php echo number_format($row['total_fee'], 2); ?></td>
            <td class="<?php echo $status_class; ?>">
                <?php echo htmlspecialchars($payment_status); ?>
            </td>
            <td>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                    <button type="submit" name="payment_status" value="Paid" class="btn btn-paid">Mark Paid</button>
                    <button type="submit" name="payment_status" value="Unpaid" class="btn btn-unpaid">Mark Unpaid</button>
                </form>
            </td>
        </tr>
        <?php } } else { ?>
        <tr>
            <td colspan="6" style="text-align: center;">No data available for the selected month. Ensure mess fees are calculated first.</td>
        </tr>
        <?php } ?>
    </table>

    <br>
    <a href="admin_dashboard.php" class="btn">Back to Dashboard</a>
</body>
</html>

<?php
// Clean up
$stmt->close();
$conn->close();
?>