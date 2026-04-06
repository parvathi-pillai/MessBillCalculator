<?php
session_start();
include("server.php");

// Check if admin is logged in
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}

// Fetch users
$users_query = "SELECT id, username FROM users";
$users = mysqli_query($conn, $users_query);
if (!$users) {
    die("Error fetching users: " . mysqli_error($conn));
}
echo "Debug: Found " . mysqli_num_rows($users) . " users in database.<br>";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    echo "Debug: POST request received.<br>";
    $date = mysqli_real_escape_string($conn, $_POST['date'] ?? '');
    echo "Debug: Date received - $date<br>";

    if (empty($date)) {
        echo "Debug: Date is empty or not set.<br>";
        $success = false;
    } elseif (!isset($_POST['attendance']) || empty($_POST['attendance'])) {
        echo "Debug: No attendance data received in POST.<br>";
        $success = false;
    } else {
        $success = true;
        echo "Debug: Attendance data received: <pre>" . print_r($_POST['attendance'], true) . "</pre><br>";

        foreach ($_POST['attendance'] as $user_id => $status) {
            $user_id = mysqli_real_escape_string($conn, $user_id);
            $status = ($status == "Present") ? "Present" : "Absent";
            echo "Debug: Processing user_id $user_id with status $status<br>";

            // Convert user_id to username
            $username_query = "SELECT username FROM users WHERE id = '$user_id'";
            $username_result = mysqli_query($conn, $username_query);
            if (!$username_result) {
                $success = false;
                echo "Debug: Error fetching username for ID $user_id: " . mysqli_error($conn) . "<br>";
                continue;
            }
            if (mysqli_num_rows($username_result) == 0) {
                $success = false;
                echo "Debug: No username found for ID $user_id<br>";
                continue;
            }
            $username_row = mysqli_fetch_assoc($username_result);
            $username = $username_row['username'];
            echo "Debug: Converted ID $user_id to username $username<br>";

            // Insert into attendance
            $query = "INSERT INTO attendance (username, date, status) 
                      VALUES ('$username', '$date', '$status') 
                      ON DUPLICATE KEY UPDATE status='$status'";
            echo "Debug: Executing query - $query<br>";

            if (mysqli_query($conn, $query)) {
                echo "Debug: Successfully saved $username for $date<br>";
            } else {
                $success = false;
                $error = mysqli_error($conn);
                echo "Debug: Error saving $username for $date: $error<br>";
                error_log("Attendance save error: $query - $error");
            }
        }
    }

    if ($success) {
        echo "<script>alert('Attendance saved successfully!'); window.location.href='mark_attendance.php';</script>";
    } else {
        echo "<script>alert('Failed to save attendance. Check debug output.');</script>";
    }
    exit; // Stop to see debug output
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Mark Attendance</title>
    <link rel="stylesheet" type="text/css" href="style.css?v=<?php echo time(); ?>">
</head>
<body>
    <div class="header">
        <h2>Mark Attendance</h2>
    </div>
    <form method="POST" action="mark_attendance.php">
        <div class="input-group">
            <label>Select Date</label>
            <input type="date" name="date" required>
        </div>
        <table border="1">
            <tr>
                <th>Username</th>
                <th>Present</th>
                <th>Absent</th>
            </tr>
            <?php 
            mysqli_data_seek($users, 0); // Reset pointer for the loop
            while ($row = mysqli_fetch_assoc($users)) { ?>
            <tr>
                <td><?php echo htmlspecialchars($row['username']); ?></td>
                <td><input type="radio" name="attendance[<?php echo $row['id']; ?>]" value="Present" required></td>
                <td><input type="radio" name="attendance[<?php echo $row['id']; ?>]" value="Absent"></td>
            </tr>
            <?php } ?>
        </table>
        <button type="submit" class="btn">Submit Attendance</button>
    </form>
    <br>
    <a href="admin_dashboard.php" class="btn">Back to Dashboard</a>
</body>
</html>