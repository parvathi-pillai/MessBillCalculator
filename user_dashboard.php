<?php
session_start();
include("server.php");

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: user_login.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>User Dashboard</title>
    <link rel="stylesheet" type="text/css" href="style.css?v=<?php echo time(); ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="header">
        <h2>User Dashboard</h2>
    </div>
    <div class="content">
        <a href="view_total_mess_fee.php" class="btn">View Total Mess Fee</a>
        <a href="view_attendance.php" class="btn">View My Attendance</a>
        <a href="view_mess_fee_breakdown.php" class="btn">View Mess Fee Breakdown</a>
        <a href="logout.php" class="btn">Logout</a>
    </div>
</body>
</html>