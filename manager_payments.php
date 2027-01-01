
<?php
session_start();
require_once 'db.php';

// Manager access only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header("Location: login.php");
    exit();
}

$message = "";

// Update payment status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_payment'])) {

    $payment_id = (int) $_POST['payment_id'];
    $new_status = $_POST['payment_status'];

    if (
        $payment_id > 0 &&
        in_array($new_status, ['verified', 'rejected'], true)
    ) {
        $stmt = $conn->prepare(
            "UPDATE payments
             SET payment_status = ?
             WHERE payment_id = ?
             AND payment_status = 'pending_verification'"
        );

        $stmt->bind_param("si", $new_status, $payment_id);

        if ($stmt->execute()) {
            $message = $stmt->affected_rows > 0
                ? "Payment status updated successfully."
                : "Payment was already processed or could not be found.";
        } else {
            $message = "Unable to update payment status.";
        }

        $stmt->close();
    } else {
        $message = "Invalid payment information.";
    }
}

// Retrieve payments and customer details
$sql = "SELECT p.*, b.user_id, b.event_date, b.total_amount,
               u.full_name
        FROM payments p
        INNER JOIN bookings b ON p.booking_id = b.booking_id
        LEFT JOIN users u ON b.user_id = u.user_id
        ORDER BY p.uploaded_at DESC";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Payment Verification | Seri Permai Caterers</title>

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
    margin-bottom: 25px;
}

.back {
    display: inline-block;
    color: #d6b66f;
    margin-bottom: 25px;
    text-decoration: none;
}

.payment-card {
    background: #1b2922;
    border: 1px solid #655638;
    border-radius: 10px;
    padding: 25px;
    margin-bottom: 25px;
}

.payment-card p {
    margin: 12px 0;
    color: #ddd;
}

.receipt {
    display: block;
    max-width: 350px;
    max-height: 350px;
    object-fit: contain;
    background: white;
    padding: 5px;
    border-radius: 6px;
    margin: 15px 0;
}

.status {
    color: #d6b66f;
    font-weight: bold;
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

.message {
    background: #263d2f;
    border: 1px solid #d6b66f;
    padding: 14px;
    margin-bottom: 20px;
    border-radius: 5px;
}

.empty {
    color: #ccc;
}
</style>
</head>

<body>

<a href="manager_dashboard.php" class="back">
    ← Back to Manager Dashboard
</a>

<h1>Customer Payment Verification</h1>

<?php if ($message !== ""): ?>
    <div class="message">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<?php if ($result && $result->num_rows > 0): ?>

    <?php while ($payment = $result->fetch_assoc()): ?>

        <div class="payment-card">

            <h2>Payment #<?php echo (int)$payment['payment_id']; ?></h2>

            <p>
                <strong>Booking Reference:</strong>
                #<?php echo (int)$payment['booking_id']; ?>
            </p>

            <p>
                <strong>Customer:</strong>
                <?php echo htmlspecialchars($payment['full_name'] ?? 'Unknown'); ?>
            </p>

            <p>
                <strong>Event Date:</strong>
                <?php echo htmlspecialchars($payment['event_date']); ?>
            </p>

            <p>
                <strong>Payment Amount:</strong>
                RM <?php echo number_format((float)$payment['amount'], 2); ?>
            </p>

            <p>
                <strong>Uploaded At:</strong>
                <?php echo htmlspecialchars($payment['uploaded_at']); ?>
            </p>

            <p>
                <strong>Payment Status:</strong>
                <span class="status">
                    <?php echo htmlspecialchars(ucwords(
                        str_replace('_', ' ', $payment['payment_status'])
                    )); ?>
                </span>
            </p>

            <h3>Uploaded Payment Receipt</h3>

            <?php
            $receipt = basename($payment['receipt_image']);
            $receiptPath = __DIR__ . '/uploads/receipts/' . $receipt;
            ?>

            <?php if ($receipt !== '' && is_file($receiptPath)): ?>

                <a href="uploads/receipts/<?php echo rawurlencode($receipt); ?>"
                   target="_blank" rel="noopener">
                    <img
                        src="uploads/receipts/<?php echo rawurlencode($receipt); ?>"
                        alt="Customer payment receipt"
                        class="receipt"
                    >
                </a>

            <?php else: ?>

                <p>Receipt image is unavailable.</p>

            <?php endif; ?>

            <?php if ($payment['payment_status'] === 'pending_verification'): ?>

                <form method="POST">

                    <input type="hidden" name="payment_id"
                           value="<?php echo (int)$payment['payment_id']; ?>">

                    <select name="payment_status" required>
                        <option value="verified">Verify Payment</option>
                        <option value="rejected">Reject Payment</option>
                    </select>

                    <button type="submit" name="update_payment">
                        UPDATE PAYMENT
                    </button>

                </form>

            <?php endif; ?>

        </div>

    <?php endwhile; ?>

<?php else: ?>

    <p class="empty">No payment records available.</p>

<?php endif; ?>

</body>
</html>
