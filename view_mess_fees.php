<?php
session_start();
include("server.php");

// Ensure admin is logged in
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}

// Get selected month (default to current month)
$selected_month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');

// Calculate total food and establishment charges for the selected month
$bill_query = "SELECT category, SUM(amount) AS total_amount FROM bills WHERE month_year = '$selected_month' GROUP BY category";
$bill_result = mysqli_query($conn, $bill_query);

// Initialize total bill values
$total_food = 0;
$total_establishment = 0;

// Store the total food and establishment bills
while ($row = mysqli_fetch_assoc($bill_result)) {
    if ($row['category'] === 'Food') {
        $total_food = $row['total_amount'];
    } elseif ($row['category'] === 'Establishment') {
        $total_establishment = $row['total_amount'];
    }
}

// Store or update total bills in `total_bills` table
$insert_query = "INSERT INTO total_bills (month_year, total_food, total_establishment) 
                 VALUES ('$selected_month', '$total_food', '$total_establishment')
                 ON DUPLICATE KEY UPDATE total_food = '$total_food', total_establishment = '$total_establishment'";

mysqli_query($conn, $insert_query);

// Fetch mess fees for all users
$query = "SELECT users.id, users.username, mess_fees.month_year, mess_fees.total_present, mess_fees.total_fee 
          FROM users 
          LEFT JOIN mess_fees 
          ON users.id = mess_fees.user_id 
          WHERE mess_fees.month_year = '$selected_month'
          ORDER BY users.id";

$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html>
<head>
    <title>All Users' Mess Fees</title>
    <link rel="stylesheet" type="text/css" href="style.css?v=<?php echo time(); ?>">
</head>
<body>
    <div class="header">
        <h2>View Mess Fees for All Users</h2>
    </div>

    <form method="GET">
        <div class="input-group">
            <label>Select Month:</label>
            <input type="month" name="month" value="<?php echo $selected_month; ?>" required>
            <button type="submit" class="btn">View</button>
        </div>
    </form>

    <h3>Mess Fees for <?php echo date('F Y', strtotime($selected_month)); ?></h3>
    <table>
        <tr>
            <th>ID</th>
            <th>Username</th>
            <th>Month</th>
            <th>Present Days</th>
            <th>Food Bills (₹)</th>
            <th>Establishment Bills (₹)</th>
            <th>Total Mess Fee (₹)</th>
        </tr>
        <?php 
        if (mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_assoc($result)) { 
        ?>
        <tr>
            <td><?php echo htmlspecialchars($row['id']); ?></td>
            <td><?php echo htmlspecialchars($row['username']); ?></td>
            <td><?php echo htmlspecialchars($row['month_year']); ?></td>
            <td><?php echo htmlspecialchars($row['total_present']); ?></td>
            <td>₹<?php echo number_format($total_food, 2); ?></td>
            <td>₹<?php echo number_format($total_establishment, 2); ?></td>
            <td>₹<?php echo number_format($row['total_fee'], 2); ?></td>
        </tr>
        <?php } } else { ?>
        <tr>
            <td colspan="7" style="text-align: center;">No data available for the selected month.</td>
        </tr>
        <?php } ?>
    </table>

    <!-- Display Total Food and Establishment Charges for the Month -->
    <h3>Total Bills for <?php echo date('F Y', strtotime($selected_month)); ?></h3>
    <table>
        <tr>
            <th>Total Food Charges (₹)</th>
            <th>Total Establishment Charges (₹)</th>
        </tr>
        <tr>
            <td>₹<?php echo number_format($total_food, 2); ?></td>
            <td>₹<?php echo number_format($total_establishment, 2); ?></td>
        </tr>
    </table>

    <br>
    <a href="admin_dashboard.php" class="btn">Back to Dashboard</a>
</body>
</html>
