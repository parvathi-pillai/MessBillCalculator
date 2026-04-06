<?php
session_start();
include("server.php");

// Check if admin is logged in
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}

// Get selected month (default to current month)
$selected_month = isset($_GET['month']) ? mysqli_real_escape_string($conn, $_GET['month']) : date('Y-m');

// Calculate total food and establishment charges for the selected month
$bill_query = "SELECT category, SUM(amount) AS total_amount FROM bills WHERE month_year = '$selected_month' GROUP BY category";
$bill_result = mysqli_query($conn, $bill_query);
if (!$bill_result) {
    die("Error fetching bills: " . mysqli_error($conn));
}

// Initialize total bill values
$total_food = 0;
$total_establishment = 0;

// Store the total food and establishment bills
while ($row = mysqli_fetch_assoc($bill_result)) {
    if ($row['category'] === 'Food') {
        $total_food = $row['total_amount'] ?? 0;
    } elseif ($row['category'] === 'Establishment') {
        $total_establishment = $row['total_amount'] ?? 0;
    }
}

// Store or update total bills in `total_bills` table
$insert_query = "INSERT INTO total_bills (month_year, total_food, total_establishment) 
                 VALUES ('$selected_month', '$total_food', '$total_establishment')
                 ON DUPLICATE KEY UPDATE total_food = '$total_food', total_establishment = '$total_establishment'";
if (!mysqli_query($conn, $insert_query)) {
    die("Error updating total_bills: " . mysqli_error($conn));
}

// Calculate total number of users
$user_count_query = "SELECT COUNT(*) as user_count FROM users";
$user_count_result = mysqli_query($conn, $user_count_query);
if (!$user_count_result) {
    die("Error counting users: " . mysqli_error($conn));
}
$user_count_data = mysqli_fetch_assoc($user_count_result);
$total_users = $user_count_data['user_count'] ?? 0;

// Calculate establishment bill per user
$establishment_bill_per_user = $total_users > 0 ? $total_establishment / $total_users : 0;

// Fetch attendance data for all users to calculate total present days and food bills
$attendance_query = "SELECT u.id, u.username, COUNT(a.status) as total_present 
                     FROM users u 
                     LEFT JOIN attendance a ON u.username = a.username 
                     AND a.status = 'Present' 
                     AND DATE_FORMAT(a.date, '%Y-%m') = '$selected_month'
                     GROUP BY u.id, u.username";
$attendance_result = mysqli_query($conn, $attendance_query);
if (!$attendance_result) {
    die("Error fetching attendance: " . mysqli_error($conn));
}

// Calculate total present days (sum of all users' present days)
$total_present_days = 0;
$attendance_data = [];
while ($row = mysqli_fetch_assoc($attendance_result)) {
    $total_present_days += $row['total_present'] ?? 0;
    $attendance_data[] = $row;
}

// Calculate food bill per day
$food_bill_per_day = $total_present_days > 0 ? $total_food / $total_present_days : 0;

// Fixed rent per user
$fixed_rent = 1200;

// Update mess_fees for each user
foreach ($attendance_data as $row) {
    $user_id = $row['id'];
    $total_present = $row['total_present'] ?? 0;

    // Calculate food bill for this user
    $food_bill_for_user = $food_bill_per_day * $total_present;

    // Total fee for this user (including fixed rent)
    $total_fee = $food_bill_for_user + $establishment_bill_per_user + $fixed_rent;

    // Update or insert into mess_fees
    $mess_fees_query = "INSERT INTO mess_fees (user_id, month_year, total_present, food_bill, establishment_bill, total_fee) 
                        VALUES ('$user_id', '$selected_month', '$total_present', '$food_bill_for_user', '$establishment_bill_per_user', '$total_fee')
                        ON DUPLICATE KEY UPDATE 
                        total_present = '$total_present', 
                        food_bill = '$food_bill_for_user', 
                        establishment_bill = '$establishment_bill_per_user', 
                        total_fee = '$total_fee'";
    if (!mysqli_query($conn, $mess_fees_query)) {
        die("Error updating mess_fees for user $user_id: " . mysqli_error($conn));
    }
}

// Fetch mess fees with payment status for display
$display_query = "SELECT users.id, users.username, mess_fees.month_year, mess_fees.total_fee, mess_fees.payment_status 
                  FROM users 
                  LEFT JOIN mess_fees 
                  ON users.id = mess_fees.user_id 
                  WHERE mess_fees.month_year = '$selected_month'
                  ORDER BY users.id";
$display_result = mysqli_query($conn, $display_query);
if (!$display_result) {
    die("Error fetching mess fees: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Total Mess Fee</title>
    <link rel="stylesheet" type="text/css" href="style.css?v=<?php echo time(); ?>">
    <style>
        /* Additional styling for payment status */
        .status-paid {
            color: #28A745; /* Green for Paid */
            font-weight: bold;
        }
        .status-unpaid {
            color: #DC3545; /* Red for Unpaid */
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>Total Mess Fee for <?php echo date('F Y', strtotime($selected_month)); ?></h2>
    </div>

    <form method="GET">
        <div class="input-group">
            <label>Select Month:</label>
            <input type="month" name="month" value="<?php echo $selected_month; ?>" required>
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
        </tr>
        <?php 
        if (mysqli_num_rows($display_result) > 0) {
            while ($row = mysqli_fetch_assoc($display_result)) { 
                $payment_status = $row['payment_status'] ?? 'Unpaid'; // Default to 'Unpaid' if null
                $status_class = ($payment_status === 'Paid') ? 'status-paid' : 'status-unpaid';
        ?>
        <tr>
            <td><?php echo htmlspecialchars($row['id']); ?></td>
            <td><?php echo htmlspecialchars($row['username']); ?></td>
            <td><?php echo htmlspecialchars($row['month_year']); ?></td>
            <td>₹<?php echo number_format($row['total_fee'], 2); ?></td>
            <td class="<?php echo $status_class; ?>"><?php echo htmlspecialchars($payment_status); ?></td>
        </tr>
        <?php } } else { ?>
        <tr>
            <td colspan="5" style="text-align: center;">No data available for the selected month.</td>
        </tr>
        <?php } ?>
    </table>

    <br>
    <a href="admin_dashboard.php" class="btn">Back to Admin Dashboard</a>
    <a href="mark_fee_status.php?month=<?php echo urlencode($selected_month); ?>" class="btn">Mark Fee Status</a>
</body>
</html>