
<?php
session_start();
require_once "db.php";

// Check customer login
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "customer"
) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];

// Retrieve bookings belonging to this customer
$sql = "SELECT *
        FROM bookings
        WHERE user_id = ?
        ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Orders | Seri Permai Caterers</title>

    <link rel="stylesheet" href="assets/style.css">

    <style>
        body {
            margin: 0;
            background: #101713;
            color: white;
        }

        .orders-header {
            background: #1b251e;
            padding: 20px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #a88746;
        }

        .orders-header h2 {
            color: #d4b36b;
            font-family: 'Cinzel', serif;
        }

        .back-button {
            background: #c6a45d;
            color: #111;
            padding: 10px 18px;
            text-decoration: none;
            border-radius: 5px;
        }

        .orders-container {
            padding: 50px 7%;
        }

        .orders-container h1 {
            text-align: center;
            color: #d4b36b;
            font-family: 'Cinzel', serif;
        }

        .orders-intro {
            text-align: center;
            color: #ccc;
            margin-bottom: 35px;
        }

        .order-card {
            background: #1b251e;
            border: 1px solid #665637;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
        }

        .order-card h3 {
            color: #d4b36b;
        }

        .order-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 20px;
        }

        .detail {
            color: #ddd;
            line-height: 1.7;
        }

        .detail strong {
            color: #d4b36b;
        }

        .order-total {
            margin-top: 20px;
            font-size: 21px;
            font-weight: bold;
            color: #d4b36b;
        }

        .status {
            display: inline-block;
            padding: 7px 15px;
            border-radius: 5px;
            background: #665637;
            color: white;
            text-transform: capitalize;
            font-weight: bold;
        }

        .status.pending {
            background: #80651e;
        }

        .status.approved {
            background: #176b3a;
        }

        .status.rejected {
            background: #852e2e;
        }

        .status.completed {
            background: #285b75;
        }

        .empty-message {
            background: #1b251e;
            border: 1px solid #665637;
            padding: 35px;
            text-align: center;
            border-radius: 10px;
            color: #ccc;
        }

        .menu-button {
            display: inline-block;
            margin-top: 15px;
            padding: 12px 20px;
            background: #c6a45d;
            color: #111;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }

        @media (max-width: 600px) {
            .orders-container {
                padding: 30px 20px;
            }

            .order-details {
                grid-template-columns: 1fr;
            }

            .orders-header {
                padding: 15px 20px;
                gap: 15px;
                flex-wrap: wrap;
            }
        }
    </style>
</head>

<body>

<header class="orders-header">

    <h2>SERI PERMAI CATERERS</h2>

    <a href="customer_dashboard.php" class="back-button">
        BACK TO DASHBOARD
    </a>

</header>

<main class="orders-container">

    <h1>My Orders</h1>

    <p class="orders-intro">
        View your catering bookings and track their current status.
    </p>

    <?php if ($result && $result->num_rows > 0): ?>

        <?php while ($order = $result->fetch_assoc()): ?>

          <?php
$status = strtolower($order["booking_status"] ?? "pending");

$statusLabels = [
    "pending" => "Waiting for Approval",
    "approved" => "Booking Approved",
    "rejected" => "Booking Rejected",
    "completed" => "Event Completed"
];

$statusText = $statusLabels[$status] ?? ucfirst($status);
?>

            <div class="order-card">

                <h3>
                    Booking Reference: #<?php echo (int) $order["booking_id"]; ?>
                </h3>

                <div>
                    Booking Status:

                   <span class="status <?php echo htmlspecialchars($status); ?>">
    <?php echo htmlspecialchars($status); ?>
</span>
                </div>

                <div class="order-details">

                    <div class="detail">
                        <strong>Event Date:</strong><br>
                        <?php echo htmlspecialchars($order["event_date"]); ?>
                    </div>

                    <div class="detail">
                        <strong>Event Time:</strong><br>
                        <?php echo htmlspecialchars($order["event_time"]); ?>
                    </div>

                    <div class="detail">
                        <strong>Event Location:</strong><br>
                        <?php echo htmlspecialchars($order["event_location"]); ?>
                    </div>

                    <div class="detail">
                        <strong>Number of Guests:</strong><br>
                        <?php echo (int) $order["number_of_guests"]; ?>
                    </div>

                </div>

                <div class="order-total">
                    Total Amount: RM
                    <?php echo number_format((float) $order["total_amount"], 2); ?>
                </div>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty-message">

            <h3>No Bookings Yet</h3>

            <p>
                You have not submitted any catering bookings.
            </p>

            <a href="customer_menu.php" class="menu-button">
                EXPLORE FOOD MENU
            </a>

        </div>

    <?php endif; ?>

</main>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
