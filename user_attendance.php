<?php
session_start();
include("server.php");

if (!isset($_SESSION['user'])) {
    header("Location: user_login.php");
    exit();
}

$user_email = mysqli_real_escape_string($conn, $_SESSION['user']);
$query = "SELECT username FROM users WHERE email = '$user_email'";
$result = mysqli_query($conn, $query);
if (!$result || mysqli_num_rows($result) == 0) {
    die("User not found: " . mysqli_error($conn));
}
$user = mysqli_fetch_assoc($result);
$username = $user['username'];
echo "Debug: Logged-in username - $username<br>";

$attendance_query = "SELECT date, status FROM attendance WHERE username = '$username' ORDER BY date DESC";
$attendance_result = mysqli_query($conn, $attendance_query);
if (!$attendance_result) {
    die("Error fetching attendance: " . mysqli_error($conn));
}

$count_query = "SELECT COUNT(*) as total_present FROM attendance WHERE username = '$username' AND status = 'Present'";
$count_result = mysqli_query($conn, $count_query);
if (!$count_result) {
    die("Error counting present days: " . mysqli_error($conn));
}
$count_row = mysqli_fetch_assoc($count_result);
$total_present = $count_row['total_present'];
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Attendance</title>
    <link rel="stylesheet" type="text/css" href="style.css?v=<?php echo time(); ?>">
</head>
<body>
    <div class="header">
        <h2>My Attendance</h2>
    </div>
    <p><strong>Total Days Present:</strong> <?php echo $total_present; ?></p>

    <table border="1">
        <tr>
            <th>Date</th>
            <th>Status</th>
        </tr>
        <?php while ($row = mysqli_fetch_assoc($attendance_result)) { ?>
        <tr>
            <td><?php echo $row['date']; ?></td>
            <td><?php echo $row['status']; ?></td>
        </tr>
        <?php } ?>
    </table>

    <br>
    <a href="user_dashboard.php" class="btn">Back to Dashboard</a>
</body>
</html>