<?php
session_start();
include("server.php");

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: user_login.php");
    exit();
}

// Fetch the username using user_id
$user_id = mysqli_real_escape_string($conn, $_SESSION['user_id']);
$query = "SELECT username FROM users WHERE id = '$user_id'";
$result = mysqli_query($conn, $query);
if (!$result || mysqli_num_rows($result) == 0) {
    die("User not found: " . mysqli_error($conn));
}
$user = mysqli_fetch_assoc($result);
$username = $user['username'];

// Get selected month (default to current month)
$selected_month = isset($_GET['month']) ? mysqli_real_escape_string($conn, $_GET['month']) : date('Y-m');

// Fetch total food and establishment bills for the selected month
$bill_query = "SELECT category, SUM(amount) AS total_amount 
               FROM bills 
               WHERE month_year = '$selected_month' 
               GROUP BY category";
$bill_result = mysqli_query($conn, $bill_query);
if (!$bill_result) {
    die("Error fetching bills: " . mysqli_error($conn));
}

// Initialize total bill values
$total_food = 0;
$total_establishment = 0;

while ($row = mysqli_fetch_assoc($bill_result)) {
    if ($row['category'] === 'Food') {
        $total_food = $row['total_amount'] ?? 0;
    } elseif ($row['category'] === 'Establishment') {
        $total_establishment = $row['total_amount'] ?? 0;
    }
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

// Fetch total present days for all users in the selected month
$attendance_query = "SELECT COUNT(*) as total_present 
                     FROM attendance 
                     WHERE status = 'Present' 
                     AND DATE_FORMAT(date, '%Y-%m') = '$selected_month'";
$attendance_result = mysqli_query($conn, $attendance_query);
if (!$attendance_result) {
    die("Error fetching total present days: " . mysqli_error($conn));
}
$attendance_data = mysqli_fetch_assoc($attendance_result);
$total_present_days = $attendance_data['total_present'] ?? 0;

// Calculate food bill per day
$food_bill_per_day = $total_present_days > 0 ? $total_food / $total_present_days : 0;

// Fetch the user's present days for the selected month
$user_present_query = "SELECT COUNT(*) as user_present 
                       FROM attendance 
                       WHERE username = '$username' 
                       AND status = 'Present' 
                       AND DATE_FORMAT(date, '%Y-%m') = '$selected_month'";
$user_present_result = mysqli_query($conn, $user_present_query);
if (!$user_present_result) {
    die("Error fetching user's present days: " . mysqli_error($conn));
}
$user_present_data = mysqli_fetch_assoc($user_present_result);
$user_present_days = $user_present_data['user_present'] ?? 0;

// Calculate food bill for this user
$food_bill_for_user = $food_bill_per_day * $user_present_days;

// Fixed rent per user
$fixed_rent = 1200;

// Calculate total mess fee for this user
$total_fee = $food_bill_for_user + $establishment_bill_per_user + $fixed_rent;
?>

<!DOCTYPE html>
<html>
<head>
    <title>Mess Fee Breakdown</title>
    <link rel="stylesheet" type="text/css" href="style.css?v=<?php echo time(); ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        /* Ensure headings are on separate lines */
        .fee-headings h3 {
            display: block;
            margin: 10px 0;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>Mess Fee Breakdown for <?php echo date('F Y', strtotime($selected_month)); ?></h2>
    </div>

    <form method="GET">
        <div class="input-group">
            <label>Select Month:</label>
            <input type="month" name="month" value="<?php echo $selected_month; ?>" required>
            <button type="submit" class="btn">View</button>
        </div>
    </form>

    <div class="content">
        <div class="fee-headings">
            <h3>Your Total Mess Fee: <span style="font-weight: 700; color: #FF6F61;">₹<?php echo number_format($total_fee, 2); ?></span></h3>
            <br><br>
            <h3>Fee Calculation Breakdown</h3>
        </div>
        <table>
            <tr>
                <th>Description</th>
                <th>Amount (₹)</th>
            </tr>
            <tr>
                <td>Total Food Bill (for all users)</td>
                <td>₹<?php echo number_format($total_food, 2); ?></td>
            </tr>
            <tr>
                <td>Total Establishment Bill (for all users)</td>
                <td>₹<?php echo number_format($total_establishment, 2); ?></td>
            </tr>
            <tr>
                <td>Food Bill Per Day (Total Food Bill / Total Present Days)</td>
                <td>₹<?php echo number_format($food_bill_per_day, 2); ?></td>
            </tr>
            <tr>
                <td>Your Present Days</td>
                <td><?php echo $user_present_days; ?> days</td>
            </tr>
            <tr>
                <td>Your Food Bill (Food Bill Per Day × Your Present Days)</td>
                <td>₹<?php echo number_format($food_bill_for_user, 2); ?></td>
            </tr>
            <tr>
                <td>Your Establishment Charge (Total Establishment Bill / Total Users)</td>
                <td>₹<?php echo number_format($establishment_bill_per_user, 2); ?></td>
            </tr>
            <tr>
                <td>Fixed Rent</td>
                <td>₹<?php echo number_format($fixed_rent, 2); ?></td>
            </tr>
            <tr>
                <td><strong>Total Mess Fee (Your Food Bill + Your Establishment Charge + Fixed Rent)</strong></td>
                <td><strong>₹<?php echo number_format($total_fee, 2); ?></strong></td>
            </tr>
        </table>
    </div>

    <br>
    <a href="user_dashboard.php" class="btn">Back to Dashboard</a>
</body>
</html>