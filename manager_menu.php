
<?php
session_start();
require_once 'db.php';

// Manager access only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header("Location: login.php");
    exit();
}

$message = "";

// Add menu item
if (isset($_POST['add_item'])) {
    $name = trim($_POST['item_name']);
    $description = trim($_POST['description']);
    $price = $_POST['price'];
    $image = trim($_POST['image']);
    $status = $_POST['status'];

    if (
        $name !== "" &&
        $price !== "" &&
        is_numeric($price) &&
        $price >= 0 &&
        in_array($status, ['available', 'unavailable'], true)
    ) {
        $stmt = $conn->prepare(
            "INSERT INTO menu_items
            (item_name, description, price, image, status)
            VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "ssdss",
            $name,
            $description,
            $price,
            $image,
            $status
        );

        $message = $stmt->execute()
            ? "Food item added successfully."
            : "Unable to add food item.";

        $stmt->close();
    } else {
        $message = "Please enter a valid food name and price.";
    }
}

// Update menu item
if (isset($_POST['update_item'])) {
    $id = (int) $_POST['menu_id'];
    $name = trim($_POST['item_name']);
    $description = trim($_POST['description']);
    $price = $_POST['price'];
    $image = trim($_POST['image']);
    $status = $_POST['status'];

    if (
        $id > 0 &&
        $name !== "" &&
        $price !== "" &&
        is_numeric($price) &&
        $price >= 0 &&
        in_array($status, ['available', 'unavailable'], true)
    ) {
        $stmt = $conn->prepare(
            "UPDATE menu_items
             SET item_name = ?, description = ?, price = ?,
                 image = ?, status = ?
             WHERE menu_id = ?"
        );

        $stmt->bind_param(
            "ssdssi",
            $name,
            $description,
            $price,
            $image,
            $status,
            $id
        );

        $message = $stmt->execute()
            ? "Food item updated successfully."
            : "Unable to update food item.";

        $stmt->close();
    } else {
        $message = "Please check the food item information.";
    }
}

// Delete menu item
if (isset($_POST['delete_item'])) {
    $id = (int) $_POST['menu_id'];

    $stmt = $conn->prepare(
        "DELETE FROM menu_items WHERE menu_id = ?"
    );

    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $message = $stmt->affected_rows > 0
            ? "Food item deleted successfully."
            : "Food item not found.";
    } else {
        $message = "Unable to delete this item. It may be linked to existing bookings.";
    }

    $stmt->close();
}

// Get all menu items
$result = $conn->query(
    "SELECT * FROM menu_items ORDER BY menu_id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Food Menu | Seri Permai Caterers</title>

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

h1, h2 {
    color: #d6b66f;
    margin-bottom: 20px;
}

.back {
    display: inline-block;
    color: #d6b66f;
    margin-bottom: 25px;
    text-decoration: none;
}

.form-box, .menu-card {
    background: #1b2922;
    border: 1px solid #655638;
    border-radius: 10px;
    padding: 25px;
    margin-bottom: 25px;
}

input, textarea, select {
    width: 100%;
    padding: 12px;
    margin: 8px 0 18px;
    border: 1px solid #777;
    border-radius: 5px;
    background: #f5f5f5;
    color: #111;
}

textarea {
    min-height: 85px;
    resize: vertical;
}

label {
    color: #d6b66f;
    font-weight: bold;
}

button {
    background: #c6a45c;
    color: #101814;
    border: none;
    padding: 11px 18px;
    border-radius: 5px;
    cursor: pointer;
    font-weight: bold;
    margin: 8px 5px 0 0;
}

.delete {
    background: #a83c3c;
    color: white;
}

.message {
    background: #263d2f;
    border: 1px solid #d6b66f;
    padding: 14px;
    margin-bottom: 20px;
    border-radius: 5px;
}

.menu-card p {
    color: #ddd;
    margin: 10px 0;
}

.menu-image {
    width: 120px;
    height: 90px;
    object-fit: cover;
    border-radius: 6px;
    margin-bottom: 15px;
}

.delete-form {
    display: inline;
}
</style>
</head>

<body>

<a href="manager_dashboard.php" class="back">
    ← Back to Manager Dashboard
</a>

<h1>Manage Food Menus</h1>

<?php if ($message !== ""): ?>
    <div class="message">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="form-box">

    <h2>Add New Food Item</h2>

    <form method="POST">

        <label>Food Name</label>
        <input type="text" name="item_name" required>

        <label>Description</label>
        <textarea name="description" required></textarea>

        <label>Price (RM)</label>
        <input type="number" name="price" min="0"
               step="0.01" required>

        <label>Image Filename</label>
        <input type="text" name="image"
               placeholder="Example: hero-food.jpg">

        <label>Availability</label>
        <select name="status">
            <option value="available">Available</option>
            <option value="unavailable">Unavailable</option>
        </select>

        <button type="submit" name="add_item">
            ADD FOOD ITEM
        </button>

    </form>

    <p style="color:#bbb; margin-top:12px;">
        Enter an image filename from your assets/images folder.
    </p>

</div>

<h2>Existing Food Items</h2>

<?php if ($result && $result->num_rows > 0): ?>

    <?php while ($item = $result->fetch_assoc()): ?>

        <div class="menu-card">

            <?php if (!empty($item['image'])): ?>
                <img
                    class="menu-image"
                    src="assets/images/<?php echo rawurlencode(basename($item['image'])); ?>"
                    alt="<?php echo htmlspecialchars($item['item_name']); ?>"
                >
            <?php endif; ?>

            <form method="POST">

                <input type="hidden" name="menu_id"
                       value="<?php echo (int)$item['menu_id']; ?>">

                <label>Food Name</label>
                <input type="text" name="item_name"
                       value="<?php echo htmlspecialchars($item['item_name']); ?>"
                       required>

                <label>Description</label>
                <textarea name="description" required><?php
                    echo htmlspecialchars($item['description']);
                ?></textarea>

                <label>Price (RM)</label>
                <input type="number" name="price"
                       value="<?php echo htmlspecialchars($item['price']); ?>"
                       min="0" step="0.01" required>

                <label>Image Filename</label>
                <input type="text" name="image"
                       value="<?php echo htmlspecialchars($item['image']); ?>">

                <label>Availability</label>
                <select name="status">
                    <option value="available"
                        <?php if ($item['status'] === 'available') echo 'selected'; ?>>
                        Available
                    </option>

                    <option value="unavailable"
                        <?php if ($item['status'] === 'unavailable') echo 'selected'; ?>>
                        Unavailable
                    </option>
                </select>

                <button type="submit" name="update_item">
                    SAVE CHANGES
                </button>

            </form>

            <form method="POST" class="delete-form"
                  onsubmit="return confirm('Delete this food item?');">

                <input type="hidden" name="menu_id"
                       value="<?php echo (int)$item['menu_id']; ?>">

                <button type="submit" name="delete_item" class="delete">
                    DELETE ITEM
                </button>

            </form>

        </div>

    <?php endwhile; ?>

<?php else: ?>

    <p>No food items available.</p>

<?php endif; ?>

</body>
</html>
