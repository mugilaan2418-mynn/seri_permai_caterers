
<?php
session_start();
require_once "db.php";

// Check Admin login
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "admin"
) {
    header("Location: login.php");
    exit();
}

// Function to count database records
function getCount($conn, $sql) {
    $result = $conn->query($sql);

    if ($result) {
        return $result->fetch_assoc()["total"];
    }

    return 0;
}

// Dashboard statistics
$totalUsers = getCount($conn, "SELECT COUNT(*) AS total FROM users");
$totalBookings = getCount($conn, "SELECT COUNT(*) AS total FROM bookings");
$totalPackages = getCount($conn, "SELECT COUNT(*) AS total FROM packages");
$totalMenuItems = getCount($conn, "SELECT COUNT(*) AS total FROM menu_items");

// Payment statistics
$totalPayments = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM payments"
);

$pendingPayments = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM payments
     WHERE payment_status = 'pending_verification'"
);

$verifiedPayments = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM payments
     WHERE payment_status = 'verified'"
);

$rejectedPayments = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM payments
     WHERE payment_status = 'rejected'"
);

// Retrieve recent users
$recentUsers = $conn->query(
    "SELECT full_name, username, email, role, created_at
     FROM users
     ORDER BY user_id DESC
     LIMIT 5"
);

// Retrieve recent catering bookings
$recentBookings = $conn->query(
    "SELECT
        b.booking_id,
        u.full_name,
        b.event_date,
        b.event_time,
        b.event_location,
        b.total_amount,
        b.booking_status
     FROM bookings b
     LEFT JOIN users u ON b.user_id = u.user_id
     ORDER BY b.booking_id DESC
     LIMIT 10"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | Seri Permai Caterers</title>

    <link rel="stylesheet" href="assets/style.css">

    <style>
        body {
            margin: 0;
            background: #101713;
            color: white;
            font-family: Arial, sans-serif;
        }

        .admin-header {
            background: #1b251e;
            padding: 20px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #a88746;
        }

        .admin-header h2 {
            color: #d4b36b;
            font-family: 'Cinzel', serif;
        }

        .logout-button {
            background: #c6a45d;
            color: #111;
            padding: 10px 18px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }

        .dashboard-container {
            padding: 45px 7%;
        }

        .dashboard-container h1 {
            color: #d4b36b;
            font-family: 'Cinzel', serif;
        }

        .dashboard-intro {
            color: #ccc;
            margin-bottom: 35px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: #1b251e;
            border: 1px solid #665637;
            border-radius: 10px;
            padding: 25px;
        }

        .stat-card h3 {
            color: #d4b36b;
            font-size: 16px;
        }

        .stat-card p {
            font-size: 30px;
            font-weight: bold;
            margin-bottom: 0;
        }

        .section-card {
            background: #1b251e;
            border: 1px solid #665637;
            border-radius: 10px;
            padding: 25px;
            overflow-x: auto;
            margin-bottom: 30px;
        }

        .section-card h2 {
            color: #d4b36b;
        }

        .management-button {
            display: inline-block;
            padding: 13px 22px;
            background: #c6a45d;
            color: #111;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            margin-top: 10px;
        }

        .management-button:hover,
        .logout-button:hover {
            background: #e2c47f;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            min-width: 600px;
        }

        th, td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #665637;
        }

        th {
            color: #d4b36b;
        }

        td {
            color: #ddd;
        }

        .role {
            text-transform: capitalize;
        }

        @media (max-width: 900px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 600px) {
            .dashboard-container {
                padding: 30px 20px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .admin-header {
                padding: 15px 20px;
                gap: 15px;
                flex-wrap: wrap;
            }
        }
    </style>
</head>

<body>

<header class="admin-header">

    <h2>SERI PERMAI CATERERS</h2>

    <a href="logout.php" class="logout-button">LOGOUT</a>

</header>

<main class="dashboard-container">

    <h1>Admin Dashboard</h1>

    <p class="dashboard-intro">
        Welcome, <?php echo htmlspecialchars($_SESSION["full_name"] ?? "Admin"); ?>.
        Monitor the catering management system from here.
    </p>

    <!-- DASHBOARD STATISTICS -->

    <div class="stats-grid">

        <div class="stat-card">
            <h3>Total Registered Users</h3>
            <p><?php echo (int) $totalUsers; ?></p>
        </div>

        <div class="stat-card">
            <h3>Total Bookings</h3>
            <p><?php echo (int) $totalBookings; ?></p>
        </div>

        <div class="stat-card">
            <h3>Total Packages</h3>
            <p><?php echo (int) $totalPackages; ?></p>
        </div>

        <div class="stat-card">
            <h3>Total Menu Items</h3>
            <p><?php echo (int) $totalMenuItems; ?></p>
        </div>

    </div>

    <!-- USER MANAGEMENT -->

    <section class="section-card">

        <h2>User Account Management</h2>

        <p>
            Create Manager accounts, view registered users
            and manage user access permissions.
        </p>

        <a href="admin_users.php" class="management-button">
            MANAGE USER ACCOUNTS
        </a>

    </section>

    <!-- RECENT CATERING BOOKINGS -->

    <section class="section-card">

        <h2>Recent Catering Bookings</h2>

        <p>
            Monitor recent customer bookings and their current status.
            Booking approval and management remain under the Manager.
        </p>

        <table>

            <thead>
                <tr>
                    <th>Booking ID</th>
                    <th>Customer</th>
                    <th>Event Date</th>
                    <th>Event Time</th>
                    <th>Location</th>
                    <th>Total Amount</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($recentBookings && $recentBookings->num_rows > 0): ?>

                    <?php while ($booking = $recentBookings->fetch_assoc()): ?>

                        <tr>
                            <td>#<?php echo (int) $booking["booking_id"]; ?></td>

                            <td>
                                <?php echo htmlspecialchars($booking["full_name"] ?? "Unknown"); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($booking["event_date"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($booking["event_time"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($booking["event_location"]); ?>
                            </td>

                            <td>
                                RM <?php echo number_format((float) $booking["total_amount"], 2); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars(ucfirst($booking["booking_status"])); ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7">No catering bookings available.</td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </section>

    <!-- PAYMENT MONITORING -->

    <section class="section-card">

        <h2>Payment Monitoring</h2>

        <p>
            Monitor customer payments and receipt verification progress.
            Payment verification is handled by the Manager.
        </p>

        <div class="stats-grid">

            <div class="stat-card">
                <h3>Total Payments</h3>
                <p><?php echo (int) $totalPayments; ?></p>
            </div>

            <div class="stat-card">
                <h3>Pending Verification</h3>
                <p><?php echo (int) $pendingPayments; ?></p>
            </div>

            <div class="stat-card">
                <h3>Verified Payments</h3>
                <p><?php echo (int) $verifiedPayments; ?></p>
            </div>

            <div class="stat-card">
                <h3>Rejected Payments</h3>
                <p><?php echo (int) $rejectedPayments; ?></p>
            </div>

        </div>

    </section>

    <!-- RECENT REGISTERED USERS -->

    <section class="section-card">

        <h2>Recent Registered Users</h2>

        <table>

            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Registration Date</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($recentUsers && $recentUsers->num_rows > 0): ?>

                    <?php while ($user = $recentUsers->fetch_assoc()): ?>

                        <tr>
                            <td><?php echo htmlspecialchars($user["full_name"]); ?></td>
                            <td><?php echo htmlspecialchars($user["username"]); ?></td>
                            <td><?php echo htmlspecialchars($user["email"]); ?></td>
                            <td class="role"><?php echo htmlspecialchars($user["role"]); ?></td>
                            <td><?php echo htmlspecialchars($user["created_at"]); ?></td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5">No registered users found.</td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </section>

</main>

</body>
</html>

<?php
$conn->close();
?>
