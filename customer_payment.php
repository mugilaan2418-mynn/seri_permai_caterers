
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

$message = "";
$message_type = "";

// Process receipt upload
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $booking_id = (int) ($_POST["booking_id"] ?? 0);

    // Check that the booking belongs to this customer
    $booking_query = $conn->prepare(
        "SELECT booking_id, total_amount, booking_status
         FROM bookings
         WHERE booking_id = ? AND user_id = ?"
    );

    $booking_query->bind_param("ii", $booking_id, $user_id);
    $booking_query->execute();

    $booking_result = $booking_query->get_result();
    $booking = $booking_result->fetch_assoc();

    $booking_query->close();

    if (!$booking) {

        $message = "Invalid booking. Please try again.";
        $message_type = "error";

    } elseif ($booking["booking_status"] === "rejected") {

        $message = "Payment cannot be uploaded for a rejected booking.";
        $message_type = "error";

    } elseif (
        !isset($_FILES["receipt"]) ||
        $_FILES["receipt"]["error"] !== UPLOAD_ERR_OK
    ) {

        $message = "Please select a valid receipt file.";
        $message_type = "error";

    } else {

        $file = $_FILES["receipt"];

        // Maximum file size: 5 MB
        if ($file["size"] > 5 * 1024 * 1024) {

            $message = "Receipt file must not exceed 5 MB.";
            $message_type = "error";

        } else {

            // Check actual file type
            $file_info = new finfo(FILEINFO_MIME_TYPE);
            $mime_type = $file_info->file($file["tmp_name"]);

            $allowed_types = [
                "image/jpeg" => "jpg",
                "image/png" => "png",
                "image/webp" => "webp"
            ];

            if (!isset($allowed_types[$mime_type])) {

                $message = "Only JPG, PNG and WEBP receipt images are allowed.";
                $message_type = "error";

            } else {

                // Check existing payment record
                $payment_query = $conn->prepare(
                    "SELECT payment_id, payment_status
                     FROM payments
                     WHERE booking_id = ?
                     ORDER BY payment_id DESC
                     LIMIT 1"
                );

                $payment_query->bind_param("i", $booking_id);
                $payment_query->execute();

                $payment_result = $payment_query->get_result();
                $existing_payment = $payment_result->fetch_assoc();

                $payment_query->close();

                if (
                    $existing_payment &&
                    $existing_payment["payment_status"] === "verified"
                ) {

                    $message = "This payment has already been verified.";
                    $message_type = "error";

                } else {

                    // Generate a unique filename
                    $extension = $allowed_types[$mime_type];

                    $filename = "receipt_" .
                        $booking_id . "_" .
                        bin2hex(random_bytes(8)) . "." .
                        $extension;

                    $upload_folder = __DIR__ . "/uploads/receipts/";

                    $destination = $upload_folder . $filename;

                    if (!is_dir($upload_folder)) {

                        $message = "Receipt upload folder was not found.";
                        $message_type = "error";

                    } elseif (
                        move_uploaded_file(
                            $file["tmp_name"],
                            $destination
                        )
                    ) {

                        $amount = (float) $booking["total_amount"];

                        if ($existing_payment) {

                            // Replace previous unverified receipt
                            $old_payment_query = $conn->prepare(
                                "SELECT receipt_image
                                 FROM payments
                                 WHERE payment_id = ?"
                            );

                            $old_payment_query->bind_param(
                                "i",
                                $existing_payment["payment_id"]
                            );

                            $old_payment_query->execute();

                            $old_result = $old_payment_query->get_result();
                            $old_payment = $old_result->fetch_assoc();

                            $old_payment_query->close();

                            $update_query = $conn->prepare(
                                "UPDATE payments
                                 SET amount = ?,
                                     receipt_image = ?,
                                     payment_status = 'pending_verification',
                                     uploaded_at = CURRENT_TIMESTAMP
                                 WHERE payment_id = ?"
                            );

                            $payment_id = (int) $existing_payment["payment_id"];

                            $update_query->bind_param(
                                "dsi",
                                $amount,
                                $filename,
                                $payment_id
                            );

                            $saved = $update_query->execute();
                            $update_query->close();

                            if ($saved && !empty($old_payment["receipt_image"])) {

                                $old_file = basename($old_payment["receipt_image"]);
                                $old_path = $upload_folder . $old_file;

                                if (is_file($old_path)) {
                                    unlink($old_path);
                                }
                            }

                        } else {

                            // Create a new payment record
                            $insert_query = $conn->prepare(
                                "INSERT INTO payments
                                 (booking_id, amount, receipt_image, payment_status)
                                 VALUES (?, ?, ?, 'pending_verification')"
                            );

                            $insert_query->bind_param(
                                "ids",
                                $booking_id,
                                $amount,
                                $filename
                            );

                            $saved = $insert_query->execute();
                            $insert_query->close();

                        }

                        if ($saved) {

                            $message = "Receipt uploaded successfully! Your payment is waiting for Manager verification.";
                            $message_type = "success";

                        } else {

                            if (is_file($destination)) {
                                unlink($destination);
                            }

                            $message = "Unable to save payment information. Please try again.";
                            $message_type = "error";

                        }

                    } else {

                        $message = "Unable to upload your receipt. Please try again.";
                        $message_type = "error";

                    }
                }
            }
        }
    }
}

// Retrieve customer's bookings
$booking_list_query = $conn->prepare(
    "SELECT *
     FROM bookings
     WHERE user_id = ?
     ORDER BY created_at DESC"
);

$booking_list_query->bind_param("i", $user_id);
$booking_list_query->execute();

$bookings = $booking_list_query->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Payment | Seri Permai Caterers</title>

    <link rel="stylesheet" href="assets/style.css">

    <style>
        body {
            margin: 0;
            background: #101713;
            color: white;
            font-family: 'Poppins', sans-serif;
        }

        .payment-header {
            background: #1b251e;
            padding: 20px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #a88746;
        }

        .payment-header h2 {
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

        .payment-container {
            width: 86%;
            max-width: 1000px;
            margin: 45px auto;
        }

        .payment-container h1 {
            text-align: center;
            color: #d4b36b;
            font-family: 'Cinzel', serif;
        }

        .intro {
            text-align: center;
            color: #ccc;
            margin-bottom: 35px;
        }

        .message {
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 7px;
            line-height: 1.5;
        }

        .success {
            background: #174b2b;
            color: #a7f0bd;
        }

        .error {
            background: #642929;
            color: #ffd0d0;
        }

        .payment-card {
            background: #1b251e;
            border: 1px solid #665637;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
        }

        .payment-card h2 {
            color: #d4b36b;
        }

        .bank-details {
            background: #101713;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            line-height: 2;
        }

        .bank-details strong {
            color: #d4b36b;
        }

        .booking-info {
            line-height: 2;
            color: #ddd;
        }

        .booking-info strong {
            color: #d4b36b;
        }

        .payment-card input[type="file"] {
            width: 100%;
            padding: 12px;
            margin-top: 10px;
            box-sizing: border-box;
            background: #101713;
            color: white;
            border: 1px solid #a88746;
            border-radius: 5px;
        }

        .upload-button {
            margin-top: 18px;
            padding: 13px 22px;
            background: #c6a45d;
            color: #111;
            border: none;
            border-radius: 5px;
            font-weight: bold;
            cursor: pointer;
        }

        .upload-button:hover {
            background: #e0c47f;
        }

        .payment-status {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 5px;
            background: #665637;
            color: white;
            font-weight: bold;
            overflow-wrap: anywhere;
        }

        .empty-message {
            text-align: center;
            background: #1b251e;
            border: 1px solid #665637;
            border-radius: 10px;
            padding: 30px;
            color: #ccc;
        }

        @media (max-width: 600px) {
            .payment-header {
                padding: 15px 20px;
                gap: 15px;
                flex-wrap: wrap;
            }

            .payment-container {
                width: 90%;
            }
        }
    </style>
</head>

<body>

<header class="payment-header">

    <h2>SERI PERMAI CATERERS</h2>

    <a href="customer_dashboard.php" class="back-button">
        BACK TO DASHBOARD
    </a>

</header>

<main class="payment-container">

    <h1>Customer Payment</h1>

    <p class="intro">
        Make your payment through manual bank transfer and upload your receipt for verification.
    </p>

    <?php if ($message !== ""): ?>

        <div class="message <?php echo htmlspecialchars($message_type); ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>

    <?php if ($bookings->num_rows > 0): ?>

        <?php while ($booking = $bookings->fetch_assoc()): ?>

            <?php

            $booking_id = (int) $booking["booking_id"];

            // Retrieve payment information for this booking
            $payment_query = $conn->prepare(
                "SELECT *
                 FROM payments
                 WHERE booking_id = ?
                 ORDER BY payment_id DESC
                 LIMIT 1"
            );

            $payment_query->bind_param("i", $booking_id);
            $payment_query->execute();

            $payment_result = $payment_query->get_result();
            $payment = $payment_result->fetch_assoc();

            $payment_query->close();

            $payment_status = $payment
                ? $payment["payment_status"]
                : "not_uploaded";

            ?>

            <section class="payment-card">

                <h2>
                    Booking Reference: #<?php echo $booking_id; ?>
                </h2>

                <div class="booking-info">

                    <strong>Event Date:</strong>
                    <?php echo htmlspecialchars($booking["event_date"]); ?>
                    <br>

                    <strong>Event Location:</strong>
                    <?php echo htmlspecialchars($booking["event_location"]); ?>
                    <br>

                    <strong>Total Amount:</strong>
                    RM <?php echo number_format((float) $booking["total_amount"], 2); ?>

                    <br>

                    <strong>Payment Status:</strong>

                    <span class="payment-status">
                        <?php
                        echo htmlspecialchars(
                            $payment_status === "not_uploaded"
                                ? "Not Uploaded"
                                : ucwords(str_replace("_", " ", $payment_status))
                        );
                        ?>
                    </span>

                </div>

                <?php if ($booking["booking_status"] !== "rejected"): ?>

                    <?php if ($payment_status !== "verified"): ?>

                        <h2>Bank Transfer Details</h2>

                        <div class="bank-details">

                            <strong>Bank Name:</strong> DEMO BANK
                            <br>

                            <strong>Account Holder:</strong> Seri Permai Caterers
                            <br>

                            <strong>Account Number:</strong> 0000000000
                            <br>

                            <strong>Amount to Transfer:</strong>
                            RM <?php echo number_format((float) $booking["total_amount"], 2); ?>

                        </div>

                        <p style="color:#ccc;">
                            Please transfer the payment manually using the sample bank details above.
                            After completing the transfer, upload your payment receipt below.
                        </p>

                        <form
                            method="POST"
                            action="customer_payment.php"
                            enctype="multipart/form-data"
                        >

                            <input
                                type="hidden"
                                name="booking_id"
                                value="<?php echo $booking_id; ?>"
                            >

                            <label for="receipt_<?php echo $booking_id; ?>">
                                Upload Payment Receipt (JPG, PNG or WEBP, maximum 5 MB)
                            </label>

                            <input
                                type="file"
                                id="receipt_<?php echo $booking_id; ?>"
                                name="receipt"
                                accept=".jpg,.jpeg,.png,.webp"
                                required
                            >

                            <button type="submit" class="upload-button">
                                UPLOAD RECEIPT
                            </button>

                        </form>

                    <?php else: ?>

                        <p style="color:#70db91;">
                            Your payment has been verified by the Manager.
                        </p>

                    <?php endif; ?>

                <?php else: ?>

                    <p style="color:#ff9999;">
                        This booking was rejected. Payment upload is unavailable.
                    </p>

                <?php endif; ?>

            </section>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty-message">

            <h2>No Bookings Found</h2>

            <p>
                You need to submit a catering booking before making a payment.
            </p>

        </div>

    <?php endif; ?>

</main>

</body>
</html>

<?php
$booking_list_query->close();
$conn->close();
?>
