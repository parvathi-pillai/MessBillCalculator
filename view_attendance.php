<?php
session_start();
include("server.php");

// Ensure admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Get selected month (default to current month)
$selected_month = isset($_GET['month']) ? mysqli_real_escape_string($conn, $_GET['month']) : date('Y-m');

// Fetch attendance records for all users in the selected month
$attendance_query = "SELECT username, date, status 
                     FROM attendance 
                     WHERE DATE_FORMAT(date, '%Y-%m') = '$selected_month'";
$attendance_result = mysqli_query($conn, $attendance_query);
if (!$attendance_result) {
    die("Error fetching attendance: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>View All Attendance</title>
    <link rel="stylesheet" type="text/css" href="style.css?v=<?php echo time(); ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="header">
        <h2>All Attendance for <?php echo date('F Y', strtotime($selected_month)); ?></h2>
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
            <th>Username</th>
            <th>Date</th>
            <th>Status</th>
        </tr>
        <?php while ($row = mysqli_fetch_assoc($attendance_result)) { ?>
            <tr>
                <td><?php echo htmlspecialchars($row['username']); ?></td>
                <td><?php echo htmlspecialchars($row['date']); ?></td>
                <td><?php echo htmlspecialchars($row['status']); ?></td>
            </tr>
        <?php } ?>
        <?php if (mysqli_num_rows($attendance_result) == 0) { ?>
            <tr>
                <td colspan="3">No attendance records found for this month.</td>
            </tr>
        <?php } ?>
    </table>

    <br>
    <a href="admin_dashboard.php" class="btn">Back to Dashboard</a>
</body>
</html>