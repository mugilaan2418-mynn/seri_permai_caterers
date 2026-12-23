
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

// Only accept POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: customer_menu.php");
    exit();
}

// Get customer details
$user_id = (int) $_SESSION["user_id"];

$event_date = trim($_POST["event_date"] ?? "");
$event_time = trim($_POST["event_time"] ?? "");
$event_location = trim($_POST["event_location"] ?? "");
$number_of_guests = filter_var(
    $_POST["number_of_guests"] ?? null,
    FILTER_VALIDATE_INT
);

$quantities = $_POST["quantities"] ?? [];

// Validate event date
$date = DateTime::createFromFormat("!Y-m-d", $event_date);

if (
    !$date ||
    $date->format("Y-m-d") !== $event_date ||
    $event_date < date("Y-m-d")
) {
    exit("Invalid event date. Please select a valid date.");
}

// Validate event time
$time = DateTime::createFromFormat("!H:i", $event_time);

if (
    !$time ||
    $time->format("H:i") !== $event_time
) {
    exit("Invalid event time. Please enter a valid time.");
}

// Validate event location
if ($event_location === "" || strlen($event_location) > 255) {
    exit("Please enter a valid event location.");
}

// Validate number of guests
if (
    $number_of_guests === false ||
    $number_of_guests < 1
) {
    exit("Please enter a valid number of guests.");
}

// Validate food quantities
if (!is_array($quantities) || empty($quantities)) {
    exit("Please select at least one food item.");
}

// Start database transaction
$conn->begin_transaction();

try {

    // Check event date availability again
    $availability_query = $conn->prepare(
        "SELECT booking_id
         FROM bookings
         WHERE event_date = ?
         AND booking_status IN ('pending', 'approved', 'completed')
         LIMIT 1"
    );

    $availability_query->bind_param("s", $event_date);
    $availability_query->execute();

    $availability_result = $availability_query->get_result();

    if ($availability_result->num_rows > 0) {
        throw new Exception(
            "Sorry! This event date is already booked. Please return to the food menu and choose another date."
        );
    }

    $availability_query->close();

    // Prepare selected food items
    $selected_items = [];
    $total_amount = 0;

    // Retrieve actual food prices from database
    $menu_query = $conn->prepare(
        "SELECT menu_id, item_name, price
         FROM menu_items
         WHERE menu_id = ?
         AND status = 'available'"
    );

    foreach ($quantities as $menu_id => $quantity) {

        // Validate menu ID
        $menu_id = filter_var($menu_id, FILTER_VALIDATE_INT);

        if ($menu_id === false || $menu_id < 1) {
            throw new Exception("Invalid food selection.");
        }

        // Validate quantity
        $quantity = filter_var($quantity, FILTER_VALIDATE_INT);

        if (
            $quantity === false ||
            $quantity < 0 ||
            $quantity > 10000
        ) {
            throw new Exception("Invalid food quantity.");
        }

        // Ignore zero quantities
        if ($quantity === 0) {
            continue;
        }

        // Retrieve food item
        $menu_query->bind_param("i", $menu_id);
        $menu_query->execute();

        $menu_result = $menu_query->get_result();
        $item = $menu_result->fetch_assoc();

        if (!$item) {
            throw new Exception(
                "A selected food item is no longer available."
            );
        }

        // Use actual database price
        $unit_price = (float) $item["price"];

        $selected_items[] = [
            "menu_id" => $menu_id,
            "quantity" => $quantity,
            "unit_price" => $unit_price
        ];

        $total_amount += $unit_price * $quantity;
    }

    $menu_query->close();

    // Ensure at least one food item is selected
    if (empty($selected_items)) {
        throw new Exception(
            "Please select at least one food item."
        );
    }

    // Create booking record
    $booking_query = $conn->prepare(
        "INSERT INTO bookings
        (
            user_id,
            package_id,
            event_date,
            event_time,
            event_location,
            number_of_guests,
            total_amount,
            booking_status
        )
        VALUES (?, NULL, ?, ?, ?, ?, ?, 'pending')"
    );

    $booking_query->bind_param(
        "isssid",
        $user_id,
        $event_date,
        $event_time,
        $event_location,
        $number_of_guests,
        $total_amount
    );

    $booking_query->execute();

    // Get generated booking ID
    $booking_id = $conn->insert_id;

    $booking_query->close();

    // Save selected food items
    $item_query = $conn->prepare(
        "INSERT INTO booking_items
        (
            booking_id,
            menu_id,
            quantity,
            unit_price
        )
        VALUES (?, ?, ?, ?)"
    );

    foreach ($selected_items as $selected) {

        $menu_id = $selected["menu_id"];
        $quantity = $selected["quantity"];
        $unit_price = $selected["unit_price"];

        $item_query->bind_param(
            "iiid",
            $booking_id,
            $menu_id,
            $quantity,
            $unit_price
        );

        $item_query->execute();
    }

    $item_query->close();

    // Save booking and food items together
    $conn->commit();

    $success = true;

} catch (Exception $error) {

    // Cancel all database changes if an error occurs
    $conn->rollback();

    $success = false;
    $error_message = $error->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Booking Result | Seri Permai Caterers</title>

    <link rel="stylesheet" href="assets/style.css">

    <style>
        body {
            margin: 0;
            background: #101713;
            color: white;
            font-family: 'Poppins', sans-serif;
        }

        .result-container {
            max-width: 650px;
            margin: 100px auto;
            padding: 40px;
            text-align: center;
            background: #1b251e;
            border: 1px solid #a88746;
            border-radius: 15px;
        }

        .result-container h1 {
            color: #d4b36b;
            font-family: 'Cinzel', serif;
        }

        .result-container p {
            color: #ddd;
            line-height: 1.7;
        }

        .result-button {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 25px;
            background: #c6a45d;
            color: #111;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }
    </style>
</head>

<body>

<div class="result-container">

    <?php if ($success): ?>

        <h1>Booking Submitted!</h1>

        <p>
            Your catering booking has been submitted successfully.
        </p>

        <p>
            Booking Reference:
            <strong>#<?php echo (int) $booking_id; ?></strong>
        </p>

        <p>
            Total Amount:
            <strong>
                RM <?php echo number_format($total_amount, 2); ?>
            </strong>
        </p>

        <p>
            Your booking status is currently pending.
            The manager will review your booking.
        </p>

    <?php else: ?>

        <h1>Booking Not Submitted</h1>

        <p>
            <?php echo htmlspecialchars($error_message); ?>
        </p>

    <?php endif; ?>

    <a href="customer_dashboard.php" class="result-button">
        BACK TO DASHBOARD
    </a>

    <?php if (!$success): ?>

        <a href="customer_menu.php" class="result-button">
            BACK TO FOOD MENU
        </a>

    <?php endif; ?>

</div>

</body>
</html>
