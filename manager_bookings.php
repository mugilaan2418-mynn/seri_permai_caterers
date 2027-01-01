
<?php
session_start();
require_once 'db.php';

// Manager access only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header("Location: login.php");
    exit();
}

$message = "";

// Update booking status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {

    $booking_id = (int) $_POST['booking_id'];
    $new_status = $_POST['booking_status'];

    $allowed_statuses = ['approved', 'rejected', 'completed'];

    if ($booking_id > 0 && in_array($new_status, $allowed_statuses, true)) {

        $stmt = $conn->prepare(
            "UPDATE bookings SET booking_status = ? WHERE booking_id = ?"
        );

        $stmt->bind_param("si", $new_status, $booking_id);

        if ($stmt->execute() && $stmt->affected_rows >= 0) {
            $message = "Booking status updated successfully.";
        } else {
            $message = "Unable to update booking status.";
        }

        $stmt->close();

    } else {
        $message = "Invalid booking information.";
    }
}

// Get all bookings and customer names
$sql = "SELECT b.*, u.full_name
        FROM bookings b
        LEFT JOIN users u ON b.user_id = u.user_id
        ORDER BY b.booking_id DESC";

$result = $conn->query($sql);

// Get selected food items for each booking
$item_sql = "SELECT bi.booking_id, bi.quantity, bi.unit_price, mi.item_name
             FROM booking_items bi
             LEFT JOIN menu_items mi ON bi.menu_id = mi.menu_id
             ORDER BY bi.booking_id DESC";

$item_result = $conn->query($item_sql);

$booking_items = [];

if ($item_result) {
    while ($item = $item_result->fetch_assoc()) {
        $booking_items[$item['booking_id']][] = $item;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Bookings | Seri Permai Caterers</title>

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
    padding: 30px 6%;
}

h1 {
    color: #d6b66f;
    margin-bottom: 20px;
}

h3 {
    color: #d6b66f;
    margin: 20px 0 12px;
}

.back {
    display: inline-block;
    color: #d6b66f;
    text-decoration: none;
    margin-bottom: 25px;
}

.message {
    background: #263d2f;
    border: 1px solid #d6b66f;
    padding: 14px;
    margin-bottom: 20px;
    border-radius: 5px;
}

.booking-card {
    background: #1b2922;
    border: 1px solid #655638;
    border-radius: 10px;
    padding: 25px;
    margin-bottom: 25px;
}

.booking-card p {
    color: #ddd;
    margin: 10px 0;
    line-height: 1.5;
}

.status {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 5px;
    background: #66552f;
    color: white;
    font-weight: bold;
}

.food-list {
    background: #101814;
    padding: 15px;
    border-radius: 6px;
    margin-top: 12px;
}

.food-list p {
    margin: 8px 0;
}

select {
    padding: 11px;
    margin: 10px 8px 0 0;
    border-radius: 5px;
    border: none;
}

button {
    background: #c6a45c;
    color: #101814;
    border: none;
    padding: 11px 18px;
    border-radius: 5px;
    cursor: pointer;
    font-weight: bold;
}

.empty {
    color: #ccc;
    padding: 20px;
}
</style>
</head>

<body>

<a href="manager_dashboard.php" class="back">
    ← Back to Manager Dashboard
</a>

<h1>Customer Booking Management</h1>

<?php if ($message !== ""): ?>
    <div class="message">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<?php if ($result && $result->num_rows > 0): ?>

    <?php while ($booking = $result->fetch_assoc()): ?>

        <div class="booking-card">

            <h2>Booking #<?php echo (int)$booking['booking_id']; ?></h2>

            <p>
                <strong>Customer:</strong>
                <?php echo htmlspecialchars($booking['full_name'] ?? 'Unknown'); ?>
            </p>

            <p>
                <strong>Event Date:</strong>
                <?php echo htmlspecialchars($booking['event_date']); ?>
            </p>

            <p>
                <strong>Event Time:</strong>
                <?php echo htmlspecialchars($booking['event_time']); ?>
            </p>

            <p>
                <strong>Location:</strong>
                <?php echo htmlspecialchars($booking['event_location']); ?>
            </p>

            <p>
                <strong>Number of Guests:</strong>
                <?php echo (int)$booking['number_of_guests']; ?>
            </p>

            <p>
                <strong>Total Amount:</strong>
                RM <?php echo number_format((float)$booking['total_amount'], 2); ?>
            </p>

            <p>
                <strong>Current Status:</strong>
                <span class="status">
                    <?php echo htmlspecialchars(ucfirst($booking['booking_status'])); ?>
                </span>
            </p>

            <h3>Selected Food Items</h3>

            <div class="food-list">

                <?php
                $id = $booking['booking_id'];

                if (!empty($booking_items[$id])):
                    foreach ($booking_items[$id] as $food):
                ?>

                    <p>
                        <?php echo htmlspecialchars($food['item_name'] ?? 'Food item unavailable'); ?>
                        × <?php echo (int)$food['quantity']; ?>
                        — RM <?php echo number_format(
                            (float)$food['unit_price'] * (int)$food['quantity'],
                            2
                        ); ?>
                    </p>

                <?php
                    endforeach;
                else:
                ?>

                    <p>No food items recorded.</p>

                <?php endif; ?>

            </div>

            <?php if (in_array($booking['booking_status'], ['pending', 'approved'], true)): ?>

                <form method="POST">

                    <input type="hidden" name="booking_id"
                           value="<?php echo (int)$booking['booking_id']; ?>">

                    <select name="booking_status" required>

                        <?php if ($booking['booking_status'] === 'pending'): ?>
                            <option value="approved">Approve Booking</option>
                            <option value="rejected">Reject Booking</option>
                        <?php else: ?>
                            <option value="completed">Mark as Completed</option>
                            <option value="rejected">Reject Booking</option>
                        <?php endif; ?>

                    </select>

                    <button type="submit" name="update_status">
                        UPDATE STATUS
                    </button>

                </form>

            <?php endif; ?>

        </div>

    <?php endwhile; ?>

<?php else: ?>

    <p class="empty">No customer bookings available.</p>

<?php endif; ?>

</body>
</html>
