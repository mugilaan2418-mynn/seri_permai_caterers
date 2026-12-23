
<?php
session_start();
require_once "db.php";

// Check customer login
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "customer") {
    header("Location: login.php");
    exit();
}

// Retrieve available food items
$sql = "SELECT * FROM menu_items
        WHERE status = 'available'
        ORDER BY menu_id DESC";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Food Menu | Seri Permai Caterers</title>

    <link rel="stylesheet" href="assets/style.css">

    <style>
        body {
            margin: 0;
            background: #101713;
            color: white;
        }

        .menu-header {
            background: #1b251e;
            padding: 20px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #a88746;
        }

        .menu-header h2 {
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

        .menu-container {
            display: block;
            width: 100%;
            box-sizing: border-box;
            padding: 50px 7%;
        }

        .menu-container h1 {
            color: #d4b36b;
            font-family: 'Cinzel', serif;
            text-align: center;
        }

        .menu-intro {
            text-align: center;
            color: #ccc;
            margin-bottom: 40px;
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
        }

        .menu-card {
            background: #1b251e;
            border: 1px solid #665637;
            border-radius: 12px;
            overflow: hidden;
        }

        .menu-card img {
            width: 100%;
            height: 210px;
            object-fit: cover;
            display: block;
        }

        .menu-card-content {
            padding: 20px;
        }

        .menu-card h3 {
            color: #d4b36b;
        }

        .menu-card p {
            color: #ccc;
            line-height: 1.6;
        }

        .menu-price {
            color: #d4b36b;
            font-size: 21px;
            font-weight: bold;
        }

        .quantity-label {
            display: block;
            margin-top: 18px;
            margin-bottom: 8px;
            color: #fff;
        }

        .quantity-input {
            width: 100%;
            padding: 11px;
            box-sizing: border-box;
            background: #101713;
            color: white;
            border: 1px solid #a88746;
            border-radius: 5px;
            font-size: 16px;
        }

        .booking-section {
            margin-top: 45px;
            padding: 30px;
            background: #1b251e;
            border: 1px solid #a88746;
            border-radius: 12px;
        }

        .booking-section h2 {
            color: #d4b36b;
        }

        .booking-fields {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .booking-fields label {
            display: block;
            margin-bottom: 8px;
            color: #ddd;
        }

        .booking-fields input {
            width: 100%;
            padding: 12px;
            box-sizing: border-box;
            background: #101713;
            color: white;
            border: 1px solid #a88746;
            border-radius: 5px;
        }

        .total-box {
            margin-top: 25px;
            padding: 18px;
            background: #101713;
            border-radius: 8px;
            color: #d4b36b;
            font-size: 22px;
            font-weight: bold;
        }

        .submit-button {
            margin-top: 20px;
            padding: 14px 25px;
            background: #c6a45d;
            color: #111;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .submit-button:hover {
            background: #e0c47f;
        }

        .submit-button:disabled {
            background: #777;
            color: #ddd;
            cursor: not-allowed;
        }

        .availability-message {
            margin-top: 12px;
            font-weight: bold;
        }

        .empty-message {
            background: #1b251e;
            padding: 35px;
            text-align: center;
            border-radius: 10px;
            color: #ccc;
        }

        @media (max-width: 900px) {
            .menu-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 600px) {
            .menu-grid,
            .booking-fields {
                grid-template-columns: 1fr;
            }

            .menu-container {
                padding: 30px 20px;
            }

            .menu-header {
                padding: 15px 20px;
                gap: 15px;
                flex-wrap: wrap;
            }

            .booking-section {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<header class="menu-header">

    <h2>SERI PERMAI CATERERS</h2>

    <a href="customer_dashboard.php" class="back-button">
        BACK TO DASHBOARD
    </a>

</header>

<main class="menu-container">

    <h1>Our Food Menu</h1>

    <p class="menu-intro">
        Select your preferred food items and enter the required quantities.
    </p>

    <?php if ($result && $result->num_rows > 0): ?>

        <form action="submit_booking.php" method="POST" id="bookingForm">

            <div class="menu-grid">

                <?php while ($item = $result->fetch_assoc()): ?>

                    <div class="menu-card">

                        <?php
                        $imageName = basename($item["image"] ?? "");
                        $imagePath = "assets/images/" . $imageName;
                        ?>

                        <?php if ($imageName !== "" && file_exists(__DIR__ . "/" . $imagePath)): ?>

                            <img
                                src="<?php echo htmlspecialchars($imagePath); ?>"
                                alt="<?php echo htmlspecialchars($item["item_name"]); ?>"
                            >

                        <?php endif; ?>

                        <div class="menu-card-content">

                            <h3>
                                <?php echo htmlspecialchars($item["item_name"]); ?>
                            </h3>

                            <p>
                                <?php echo htmlspecialchars($item["description"] ?? ""); ?>
                            </p>

                            <div class="menu-price">
                                RM <?php echo number_format((float)$item["price"], 2); ?>
                            </div>

                            <label class="quantity-label">
                                Quantity:
                            </label>

                            <input
                                type="number"
                                class="quantity-input"
                                name="quantities[<?php echo (int)$item["menu_id"]; ?>]"
                                min="0"
                                value="0"
                                data-price="<?php echo htmlspecialchars($item["price"]); ?>"
                            >

                        </div>

                    </div>

                <?php endwhile; ?>

            </div>

            <div class="booking-section">

                <h2>Event Details</h2>

                <p style="color:#ccc;">
                    Please provide your event information before submitting your booking.
                </p>

                <div class="booking-fields">

                    <div>

                        <label>Event Date</label>

                        <input
                            type="date"
                            name="event_date"
                            id="event_date"
                            min="<?php echo date('Y-m-d'); ?>"
                            required
                        >

                        <button
                            type="button"
                            class="submit-button"
                            id="checkDateBtn"
                        >
                            CHECK DATE AVAILABILITY
                        </button>

                        <p
                            id="availabilityMessage"
                            class="availability-message"
                        ></p>

                    </div>

                    <div>

                        <label>Event Time</label>

                        <input
                            type="time"
                            name="event_time"
                            required
                        >

                    </div>

                    <div>

                        <label>Event Location</label>

                        <input
                            type="text"
                            name="event_location"
                            placeholder="Enter event location"
                            required
                        >

                    </div>

                    <div>

                        <label>Number of Guests</label>

                        <input
                            type="number"
                            name="number_of_guests"
                            min="1"
                            placeholder="Enter number of guests"
                            required
                        >

                    </div>

                </div>

                <div class="total-box">
                    Estimated Total: RM
                    <span id="totalAmount">0.00</span>
                </div>

                <button
                    type="submit"
                    class="submit-button"
                    id="submitBookingBtn"
                    disabled
                >
                    SUBMIT BOOKING
                </button>

            </div>

        </form>

    <?php else: ?>

        <div class="empty-message">

            <h3>No Food Items Available Yet</h3>

            <p>
                Our food menu will be updated soon.
                Please check again later.
            </p>

        </div>

    <?php endif; ?>

</main>

<script>

// Calculate estimated food total

const quantityInputs = document.querySelectorAll(".quantity-input");
const totalAmount = document.getElementById("totalAmount");

function calculateTotal() {

    let total = 0;

    quantityInputs.forEach(function(input) {

        const quantity = parseInt(input.value) || 0;
        const price = parseFloat(input.dataset.price) || 0;

        total += quantity * price;

    });

    if (totalAmount) {
        totalAmount.textContent = total.toFixed(2);
    }

}

quantityInputs.forEach(function(input) {
    input.addEventListener("input", calculateTotal);
});


// Event date availability checking

const eventDateInput = document.getElementById("event_date");
const checkDateBtn = document.getElementById("checkDateBtn");
const availabilityMessage = document.getElementById("availabilityMessage");
const submitBookingBtn = document.getElementById("submitBookingBtn");

if (eventDateInput && checkDateBtn && availabilityMessage && submitBookingBtn) {

    // Reset availability when customer changes the date

    eventDateInput.addEventListener("change", function() {

        availabilityMessage.textContent = "";
        submitBookingBtn.disabled = true;

    });


    // Check selected event date

    checkDateBtn.addEventListener("click", async function() {

        const selectedDate = eventDateInput.value;

        if (selectedDate === "") {

            availabilityMessage.textContent =
                "Please select an event date first.";

            availabilityMessage.style.color = "#ff7777";

            return;

        }

        checkDateBtn.disabled = true;
        checkDateBtn.textContent = "CHECKING...";

        submitBookingBtn.disabled = true;

        const formData = new FormData();

        formData.append("event_date", selectedDate);

        try {

            const response = await fetch("check_date.php", {
                method: "POST",
                body: formData
            });

            if (!response.ok) {
                throw new Error("Server error");
            }

            const data = await response.json();

            availabilityMessage.textContent = data.message;

            if (data.status === "available") {

                availabilityMessage.style.color = "#70db91";
                submitBookingBtn.disabled = false;

            } else {

                availabilityMessage.style.color = "#ff7777";
                submitBookingBtn.disabled = true;

            }

        } catch (error) {

            availabilityMessage.textContent =
                "Unable to check availability. Please try again.";

            availabilityMessage.style.color = "#ff7777";

            submitBookingBtn.disabled = true;

        }

        checkDateBtn.disabled = false;

        checkDateBtn.textContent = "CHECK DATE AVAILABILITY";

    });

}

</script>

</body>
</html>
