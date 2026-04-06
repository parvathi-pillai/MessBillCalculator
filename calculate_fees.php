<?php
session_start();
include("server.php");

// Ensure admin is logged in
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Mess Fees & Bills Management</title>
    <link rel="stylesheet" type="text/css" href="style.css?v=<?php echo time(); ?>">
</head>
<body>
    <div class="header">
        <h2>Mess Fees & Bills Management</h2>
    </div>

    <!-- Navigation to Bill Entry Pages -->
    <div class="bill-categories">
        <h3>Add Bills</h3>
        <button onclick="window.location.href='add_food_bill.php'">Add Food Bills</button>
        <button onclick="window.location.href='add_establishment_bill.php'">Add Establishment Bills</button>
    </div>

    <br>
    <a href="admin_dashboard.php" class="btn">Back to Dashboard</a>
</body>
</html>