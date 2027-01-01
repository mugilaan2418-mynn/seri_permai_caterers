
<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header("Location: login.php");
    exit();
}

function getCount($conn, $sql) {
    $result = $conn->query($sql);
    if (!$result) {
        return 0;
    }

    $row = $result->fetch_assoc();
    return (int)$row['total'];
}

$pendingBookings = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM bookings WHERE booking_status = 'pending'"
);

$pendingPayments = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM payments WHERE payment_status = 'pending_verification'"
);

$totalPackages = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM packages"
);

$totalMenus = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM menu_items"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manager Dashboard | Seri Permai Caterers</title>

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
    font-family: Arial, sans-serif;
}

body {
    background: #101814;
    color: white;
    min-height: 100vh;
}

header {
    background: #17251e;
    padding: 22px 7%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #c6a45c;
}

header h2 {
    color: #d6b66f;
}

.logout {
    color: white;
    text-decoration: none;
    border: 1px solid #d6b66f;
    padding: 10px 18px;
    border-radius: 5px;
}

.container {
    width: 86%;
    margin: 50px auto;
}

h1 {
    color: #d6b66f;
    margin-bottom: 12px;
}

.welcome {
    color: #ccc;
    margin-bottom: 35px;
}

.dashboard-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 22px;
}

.dashboard-card {
    background: #1b2922;
    border: 1px solid #655638;
    border-radius: 10px;
    padding: 25px;
}

.dashboard-card h3 {
    color: #d6b66f;
    margin-bottom: 15px;
}

.dashboard-card p {
    color: #ccc;
    margin-bottom: 18px;
}

.number {
    font-size: 35px;
    font-weight: bold;
    margin-bottom: 18px;
}

.view-btn {
    display: inline-block;
    background: #c6a45c;
    color: #101814;
    padding: 11px 18px;
    border-radius: 5px;
    text-decoration: none;
    font-weight: bold;
}

@media(max-width: 600px) {
    .container {
        width: 90%;
    }

    header {
        padding: 20px 5%;
    }
}
</style>
</head>

<body>

<header>
    <h2>SERI PERMAI CATERERS</h2>
    <a href="logout.php" class="logout">LOGOUT</a>
</header>

<div class="container">

    <h1>Manager Dashboard</h1>

    <p class="welcome">
        Welcome back,
        <?php echo htmlspecialchars($_SESSION['full_name']); ?>.
        Manage your catering operations here.
    </p>

    <div class="dashboard-grid">

        <div class="dashboard-card">
            <h3>Catering Packages</h3>
            <p>Add, edit and manage catering packages.</p>
            <div class="number"><?php echo $totalPackages; ?></div>
            <a href="manager_packages.php" class="view-btn">
                MANAGE PACKAGES
            </a>
        </div>

        <div class="dashboard-card">
            <h3>Food Menus</h3>
            <p>Manage food items, prices and availability.</p>
            <div class="number"><?php echo $totalMenus; ?></div>
            <a href="manager_menu.php" class="view-btn">
                MANAGE MENUS
            </a>
        </div>

        <div class="dashboard-card">
            <h3>Customer Bookings</h3>
            <p>Review and update customer bookings.</p>
            <div class="number"><?php echo $pendingBookings; ?></div>
            <a href="manager_bookings.php" class="view-btn">
                MANAGE BOOKINGS
            </a>
        </div>

        <div class="dashboard-card">
            <h3>Payment Verification</h3>
            <p>Review uploaded receipts and verify payments.</p>
            <div class="number"><?php echo $pendingPayments; ?></div>
            <a href="manager_payments.php" class="view-btn">
                VERIFY PAYMENTS
            </a>
        </div>

    </div>

</div>

</body>
</html>
