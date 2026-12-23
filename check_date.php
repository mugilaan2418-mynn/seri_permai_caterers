
<?php
session_start();
require_once "db.php";

header("Content-Type: application/json");

// Check customer login
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "customer") {
    echo json_encode([
        "status" => "error",
        "message" => "Please login as a customer."
    ]);
    exit();
}

// Get selected event date
$eventDate = $_POST["event_date"] ?? "";

// Check empty date
if (empty($eventDate)) {
    echo json_encode([
        "status" => "error",
        "message" => "Please select an event date first."
    ]);
    exit();
}

// Validate date format
$date = DateTime::createFromFormat("!Y-m-d", $eventDate);

if (!$date || $date->format("Y-m-d") !== $eventDate) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid event date."
    ]);
    exit();
}

// Check whether the date is already booked
$sql = "SELECT booking_id
        FROM bookings
        WHERE event_date = ?
        AND booking_status IN ('pending', 'approved', 'completed')
        LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $eventDate);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows > 0) {

    echo json_encode([
        "status" => "unavailable",
        "message" => "Sorry! This event date is already booked. Please choose another date."
    ]);

} else {

    echo json_encode([
        "status" => "available",
        "message" => "Great! This event date is currently available."
    ]);

}

$stmt->close();
$conn->close();
?>
