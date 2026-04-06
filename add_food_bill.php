<?php
session_start();
include("server.php");

// Ensure admin is logged in
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}

$error = "";
$total_food = 0;
$selected_month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');

// Handle food bill addition
if ($_SERVER["REQUEST_METHOD"] == "POST" && !isset($_POST['calculate_total_food'])) {
    $subcategory = mysqli_real_escape_string($conn, $_POST['subcategory'] ?? '');
    $amount = mysqli_real_escape_string($conn, $_POST['amount'] ?? '');
    $bill_date = mysqli_real_escape_string($conn, $_POST['bill_date'] ?? '');
    $month_year = mysqli_real_escape_string($conn, $_POST['month_year'] ?? '');

    if (!$subcategory || !$amount || !$bill_date || !$month_year) {
        $error = "Please fill in all bill details.";
    } else {
        $bill_query = "INSERT INTO bills (category, subcategory, amount, bill_date, month_year) 
                       VALUES ('Food', '$subcategory', '$amount', '$bill_date', '$month_year')";

        if (mysqli_query($conn, $bill_query)) {
            // Update total food bills in total_bills
            $food_query = "SELECT SUM(amount) AS total_food FROM bills WHERE category = 'Food' AND month_year = '$month_year'";
            $food_result = mysqli_query($conn, $food_query);
            if ($food_result) {
                $food_data = mysqli_fetch_assoc($food_result);
                $total_food = $food_data['total_food'] ?? 0;

                $update_query = "INSERT INTO total_bills (month_year, total_food) 
                                 VALUES ('$month_year', '$total_food')
                                 ON DUPLICATE KEY UPDATE total_food = '$total_food'";
                if (!mysqli_query($conn, $update_query)) {
                    $error = "Error updating total_bills: " . mysqli_error($conn);
                } else {
                    echo "<script>alert('Food Bill added successfully!'); window.location.href='add_food_bill.php?month=$month_year';</script>";
                }
            } else {
                $error = "Error calculating total food bill: " . mysqli_error($conn);
            }
        } else {
            $error = "Error adding bill: " . mysqli_error($conn);
        }
    }
}

// Calculate total food bills for the selected month
if (isset($_POST['calculate_total_food'])) {
    $selected_month = mysqli_real_escape_string($conn, $_POST['month_year'] ?? $selected_month);
    $food_query = "SELECT SUM(amount) AS total_food FROM bills WHERE category = 'Food' AND month_year = '$selected_month'";
    $food_result = mysqli_query($conn, $food_query);
    if ($food_result) {
        $food_data = mysqli_fetch_assoc($food_result);
        $total_food = $food_data['total_food'] ?? 0;
    } else {
        $error = "Error calculating total food bill: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Food Bill</title>
    <link rel="stylesheet" type="text/css" href="style.css?v=<?php echo time(); ?>">
</head>
<body>
    <div class="header">
        <h2>Add Food Bill</h2>
    </div>

    <form method="POST">
        <div class="input-group">
            <label>Select Month & Year</label>
            <input type="month" name="month_year" value="<?php echo $selected_month; ?>" required>
        </div>
        <div class="input-group">
            <label>Bill Date</label>
            <input type="date" name="bill_date" required>
        </div>
        <div class="input-group">
            <label>Food Category</label>
            <select name="subcategory" required>
                <option value="Vegetables">Vegetables</option>
                <option value="Meat">Meat</option>
                <option value="Fish">Fish</option>
                <option value="Chicken">Chicken</option>
                <option value="Milk">Milk</option>
                <option value="Snacks">Snacks</option>
                <option value="SupplyCo">SupplyCo</option>
            </select>
        </div>
        <div class="input-group">
            <label>Amount (₹)</label>
            <input type="number" name="amount" step="0.01" required>
        </div>
        <button type="submit" class="btn">Add Food Bill</button>
    </form>

    <br>

    <!-- Button to Calculate Total Food Bill -->
    <form method="POST">
        <input type="hidden" name="month_year" value="<?php echo $selected_month; ?>">
        <button type="submit" name="calculate_total_food" class="btn">View Total Food Bill</button>
    </form>

    <!-- Display Total Food Bill -->
    <?php if ($total_food > 0): ?>
        <h3>Total Food Bill for <?php echo date('F Y', strtotime($selected_month)); ?>: ₹<?php echo number_format($total_food, 2); ?></h3>
    <?php endif; ?>

    <?php if ($error): ?>
        <p style="color: red; text-align: center;"><?php echo $error; ?></p>
    <?php endif; ?>

    <br>
    <a href="calculate_fees.php" class="btn">Back</a>
</body>
</html>