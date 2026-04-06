<?php
session_start();
include("server.php");

// Ensure admin is logged in
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}

// Get bill type from URL (food or establishment)
$type = isset($_GET['type']) ? mysqli_real_escape_string($conn, $_GET['type']) : 'food';
$selected_month = isset($_GET['month']) ? mysqli_real_escape_string($conn, $_GET['month']) : date('Y-m');

// Get total sum of food charges directly from the bills table
$food_query = "SELECT SUM(amount) AS total_food FROM bills WHERE category = 'Food' AND month_year = '$selected_month'";
$food_result = mysqli_query($conn, $food_query);
if (!$food_result) {
    die("Error fetching food bills: " . mysqli_error($conn));
}
$food_data = mysqli_fetch_assoc($food_result);
$total_food = $food_data['total_food'] ?? 0;

// Get total sum of establishment charges from the bills table
$establishment_query = "SELECT SUM(amount) AS total_establishment FROM bills WHERE category = 'Establishment' AND month_year = '$selected_month'";
$establishment_result = mysqli_query($conn, $establishment_query);
if (!$establishment_result) {
    die("Error fetching establishment bills: " . mysqli_error($conn));
}
$establishment_data = mysqli_fetch_assoc($establishment_result);
$total_establishment = $establishment_data['total_establishment'] ?? 0;
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Total Bills</title>
    <link rel="stylesheet" type="text/css" href="style.css">
</head>
<body>
    <div class="header">
        <h2>View Total <?php echo ucfirst($type); ?> Charges</h2>
    </div>

    <form method="GET">
        <div class="input-group">
            <label>Select Month:</label>
            <input type="month" name="month" value="<?php echo $selected_month; ?>" required>
            <?php
session_start();
include("server.php");

// Ensure admin is logged in
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}

// Get bill type from URL (food or establishment)
$type = isset($_GET['type']) ? mysqli_real_escape_string($conn, $_GET['type']) : 'food';
$selected_month = isset($_GET['month']) ? mysqli_real_escape_string($conn, $_GET['month']) : date('Y-m');

// Get total sum of food charges directly from the bills table
$food_query = "SELECT SUM(amount) AS total_food FROM bills WHERE category = 'Food' AND month_year = '$selected_month'";
$food_result = mysqli_query($conn, $food_query);
if (!$food_result) {
    die("Error fetching food bills: " . mysqli_error($conn));
}
$food_data = mysqli_fetch_assoc($food_result);
$total_food = $food_data['total_food'] ?? 0;

// Get total sum of establishment charges from the bills table
$establishment_query = "SELECT SUM(amount) AS total_establishment FROM bills WHERE category = 'Establishment' AND month_year = '$selected_month'";
$establishment_result = mysqli_query($conn, $establishment_query);
if (!$establishment_result) {
    die("Error fetching establishment bills: " . mysqli_error($conn));
}
$establishment_data = mysqli_fetch_assoc($establishment_result);
$total_establishment = $establishment_data['total_establishment'] ?? 0;

// Fetch per-user breakdown from mess_fees
$breakdown_query = "SELECT users.username, mess_fees.food_bill, mess_fees.establishment_bill 
                    FROM users 
                    LEFT JOIN mess_fees 
                    ON users.id = mess_fees.user_id 
                    WHERE mess_fees.month_year = '$selected_month'";
$breakdown_result = mysqli_query($conn, $breakdown_query);
if (!$breakdown_result) {
    die("Error fetching breakdown: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Total Bills</title>
    <link rel="stylesheet" type="text/css" href="style.css?v=<?php echo time(); ?>">
</head>
<body>
    <div class="header">
        <h2>View Total <?php echo ucfirst($type); ?> Charges</h2>
    </div>

    <form method="GET">
        <div class="input-group">
            <label>Select Month:</label>
            <input type="month" name="month" value="<?php echo $selected_month; ?>" required>
            <input type="hidden" name="type" value="<?php echo $type; ?>">
            <button type="submit" class="btn">View</button>
        </div>
    </form>

    <h3>Total <?php echo ucfirst($type); ?> Charges for <?php echo date('F Y', strtotime($selected_month)); ?></h3>
    <table>
        <tr>
            <th>Total <?php echo ucfirst($type); ?> Charges (₹)</th>
        </tr>
        <tr>
            <td>₹<?php echo number_format($type === 'food' ? $total_food : $total_establishment, 2); ?></td>
        </tr>
    </table>

    <h3>Per-User Breakdown for <?php echo date('F Y', strtotime($selected_month)); ?></h3>
    <table>
        <tr>
            <th>Username</th>
            <th>Food Bill (₹)</th>
            <th>Establishment Bill (₹)</th>
        </tr>
        <?php 
        if (mysqli_num_rows($breakdown_result) > 0) {
            while ($row = mysqli_fetch_assoc($breakdown_result)) { 
        ?>
        <tr>
            <td><?php echo htmlspecialchars($row['username']); ?></td>
            <td>₹<?php echo number_format($row['food_bill'], 2); ?></td>
            <td>₹<?php echo number_format($row['establishment_bill'], 2); ?></td>
        </tr>
        <?php } } else { ?>
        <tr>
            <td colspan="3" style="text-align: center;">No data available for the selected month.</td>
        </tr>
        <?php } ?>
    </table>

    <br>
    <a href="calculate_fees.php" class="btn">Back</a>
</body>
</html>  <input type="hidden" name="type" value="<?php echo $type; ?>">
            <button type="submit" class="btn">View</button>
        </div>
    </form>

    <h3>Total <?php echo ucfirst($type); ?> Charges for <?php echo date('F Y', strtotime($selected_month)); ?></h3>
    <table>
        <tr>
            <th>Total <?php echo ucfirst($type); ?> Charges (₹)</th>
        </tr>
        <tr>
            <td>₹<?php echo number_format($type === 'food' ? $total_food : $total_establishment, 2); ?></td>
        </tr>
    </table>

    <br>
    <a href="calculate_fees.php" class="btn">Back</a>
</body>
</html>