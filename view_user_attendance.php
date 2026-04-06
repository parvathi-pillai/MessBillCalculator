<?php
session_start();
include("server.php");

// Ensure admin is logged in
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}

// Get the username from the GET parameter
$username = isset($_GET['username']) ? mysqli_real_escape_string($conn, $_GET['username']) : '';
if (empty($username)) {
    die("No username provided.");
}

// Handle delete request
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_id'])) {
    $delete_id = mysqli_real_escape_string($conn, $_POST['delete_id']);
    $delete_query = "DELETE FROM attendance WHERE id = '$delete_id' AND username = '$username'";
    if (mysqli_query($conn, $delete_query)) {
        echo "<script>alert('Attendance record deleted successfully!'); window.location.href='view_user_attendance.php?username=" . urlencode($username) . "';</script>";
    } else {
        echo "<script>alert('Error deleting record: " . mysqli_error($conn) . "');</script>";
    }
}

// Fetch attendance records
$attendance_query = "SELECT id, date, status FROM attendance WHERE username = '$username' ORDER BY date DESC";
$attendance_result = mysqli_query($conn, $attendance_query);
if (!$attendance_result) {
    die("Error fetching attendance: " . mysqli_error($conn));
}

// Count total present days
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
    <title>User Attendance</title>
    <link rel="stylesheet" type="text/css" href="style.css?v=<?php echo time(); ?>">
</head>
<body>
    <div class="header">
        <h2>Attendance of <?php echo htmlspecialchars($username); ?></h2>
    </div>
    <p><strong>Total Days Present:</strong> <?php echo $total_present; ?></p>

    <form method="POST" onsubmit="return confirm('Are you sure you want to delete this record?');">
        <table>
            <tr>
                <th>Date</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
            <?php if (mysqli_num_rows($attendance_result) > 0) { ?>
                <?php while ($row = mysqli_fetch_assoc($attendance_result)) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['date']); ?></td>
                        <td><?php echo htmlspecialchars($row['status']); ?></td>
                        <td>
                            <input type="hidden" name="delete_id" value="<?php echo $row['id']; ?>">
                            <button type="submit" class="btn">Delete</button>
                        </td>
                    </tr>
                <?php } ?>
            <?php } else { ?>
                <tr>
                    <td colspan="3" style="text-align: center;">No attendance records found for this user.</td>
                </tr>
            <?php } ?>
        </table>
    </form>

    <br>
    <a href="view_attendance.php" class="btn">Back to Attendance Records</a>
</body>
</html>