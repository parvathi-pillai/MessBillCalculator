<?php
session_start();
include("server.php");

// Ensure admin is logged in
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}

$error = "";

// Handle establishment bill addition
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $subcategory = $_POST['subcategory'];
    $amount = $_POST['amount'];
    $bill_date = $_POST['bill_date'];
    $month_year = $_POST['month_year'];

    if (!$subcategory || !$amount || !$bill_date || !$month_year) {
        $error = "Please fill in all bill details.";
    } else {
        $bill_query = "INSERT INTO bills (category, subcategory, amount, bill_date, month_year) 
                       VALUES ('Establishment', '$subcategory', '$amount', '$bill_date', '$month_year')";

        if (mysqli_query($conn, $bill_query)) {
            echo "<script>alert('Establishment Bill added successfully!'); window.location.href='calculate_fees.php';</script>";
        } else {
            $error = "Error adding bill: " . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Establishment Bill</title>
    <link rel="stylesheet" type="text/css" href="style.css?v=<?php echo time(); ?>">
</head>
<body>
    <div class="header">
        <h2>Add Establishment Bill</h2>
    </div>

    <form method="POST">
        <div class="input-group">
            <label>Select Month & Year</label>
            <input type="month" name="month_year" required>
        </div>
        <div class="input-group">
            <label>Bill Date</label>
            <input type="date" name="bill_date" required>
        </div>
        <div class="input-group">
            <label>Establishment Category</label>
            <select name="subcategory" required>
                <option value="Cooking-cleaning expenses">Cooking-cleaning expenses</option>
                <option value="Electricity charges">Electricity charges</option>
                <option value="Security charges">Security charges</option>
                <option value="Newspaper">Newspaper</option>
                <option value="Other expenses">Other expenses</option>
            </select>
        </div>
        <div class="input-group">
            <label>Amount (₹)</label>
            <input type="number" name="amount" step="0.01" required>
        </div>
        <button type="submit" class="btn">Add Establishment Bill</button>
    </form>

    <?php if ($error): ?>
        <p style="color: red; text-align: center;"><?php echo $error; ?></p>
    <?php endif; ?>

    <br>
    <a href="calculate_fees.php" class="btn">Back</a>
</body>
</html>
