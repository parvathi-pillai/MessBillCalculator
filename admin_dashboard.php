<?php
session_start();
include("server.php");

// Ensure admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
    <link rel="stylesheet" type="text/css" href="style.css?v=<?php echo time(); ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="header">
        <h2>Welcome, Admin!</h2>
    </div>

    <div class="content">
        <a href="mark_attendance.php" class="btn">Mark Attendance</a>
        <a href="view_all_attendance.php" class="btn">View Attendance</a>
        <a href="logout.php" class="btn">Logout</a>
    </div>
</body>
</html>