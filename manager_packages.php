
<?php
session_start();
require_once 'db.php';

// Manager access only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header("Location: login.php");
    exit();
}

$message = "";

// Add package
if (isset($_POST['add_package'])) {
    $name = trim($_POST['package_name']);
    $description = trim($_POST['description']);
    $price = $_POST['price'];

    if ($name !== "" && $price !== "" && is_numeric($price) && $price >= 0) {
        $stmt = $conn->prepare(
            "INSERT INTO packages (package_name, description, price, status)
             VALUES (?, ?, ?, 'active')"
        );
        $stmt->bind_param("ssd", $name, $description, $price);

        if ($stmt->execute()) {
            $message = "Package added successfully.";
        } else {
            $message = "Unable to add package.";
        }
        $stmt->close();
    } else {
        $message = "Please enter a valid package name and price.";
    }
}

// Update package
if (isset($_POST['update_package'])) {
    $id = (int) $_POST['package_id'];
    $name = trim($_POST['package_name']);
    $description = trim($_POST['description']);
    $price = $_POST['price'];
    $status = $_POST['status'];

    if (
        $id > 0 && $name !== "" &&
        $price !== "" && is_numeric($price) && $price >= 0 &&
        in_array($status, ['active', 'inactive'], true)
    ) {
        $stmt = $conn->prepare(
            "UPDATE packages
             SET package_name = ?, description = ?, price = ?, status = ?
             WHERE package_id = ?"
        );
        $stmt->bind_param("ssdsi", $name, $description, $price, $status, $id);

        if ($stmt->execute()) {
            $message = "Package updated successfully.";
        } else {
            $message = "Unable to update package.";
        }
        $stmt->close();
    } else {
        $message = "Please check the package information.";
    }
}

// Delete package
if (isset($_POST['delete_package'])) {
    $id = (int) $_POST['package_id'];

    $stmt = $conn->prepare(
        "DELETE FROM packages WHERE package_id = ?"
    );
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $message = "Package deleted successfully.";
    } else {
        $message = "Unable to delete package. It may be linked to existing bookings.";
    }
    $stmt->close();
}

// Get packages
$result = $conn->query(
    "SELECT * FROM packages ORDER BY package_id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Packages | Seri Permai Caterers</title>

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

.form-box, .package-card {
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

button {
    background: #c6a45c;
    color: #101814;
    border: none;
    padding: 11px 18px;
    border-radius: 5px;
    cursor: pointer;
    font-weight: bold;
    margin-right: 5px;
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

.package-card p {
    margin: 10px 0;
    color: #ddd;
}

.package-card form {
    margin-top: 15px;
}

.package-card .delete-form {
    display: inline;
}

label {
    color: #d6b66f;
    font-weight: bold;
}
</style>
</head>

<body>

<a href="manager_dashboard.php" class="back">
    ← Back to Manager Dashboard
</a>

<h1>Manage Catering Packages</h1>

<?php if ($message !== ""): ?>
    <div class="message">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="form-box">
    <h2>Add New Package</h2>

    <form method="POST">
        <label>Package Name</label>
        <input type="text" name="package_name" required>

        <label>Description</label>
        <textarea name="description" required></textarea>

        <label>Package Price (RM)</label>
        <input type="number" name="price" min="0" step="0.01" required>

        <button type="submit" name="add_package">
            ADD PACKAGE
        </button>
    </form>
</div>

<h2>Existing Packages</h2>

<?php if ($result && $result->num_rows > 0): ?>

    <?php while ($package = $result->fetch_assoc()): ?>

        <div class="package-card">

            <form method="POST">
                <input type="hidden" name="package_id"
                       value="<?php echo (int)$package['package_id']; ?>">

                <label>Package Name</label>
                <input type="text" name="package_name"
                       value="<?php echo htmlspecialchars($package['package_name']); ?>"
                       required>

                <label>Description</label>
                <textarea name="description" required><?php
                    echo htmlspecialchars($package['description']);
                ?></textarea>

                <label>Price (RM)</label>
                <input type="number" name="price"
                       value="<?php echo htmlspecialchars($package['price']); ?>"
                       min="0" step="0.01" required>

                <label>Status</label>
                <select name="status">
                    <option value="active"
                        <?php if ($package['status'] === 'active') echo 'selected'; ?>>
                        Active
                    </option>

                    <option value="inactive"
                        <?php if ($package['status'] === 'inactive') echo 'selected'; ?>>
                        Inactive
                    </option>
                </select>

                <button type="submit" name="update_package">
                    SAVE CHANGES
                </button>

            </form>

            <form method="POST" class="delete-form"
                  onsubmit="return confirm('Delete this package?');">
                <input type="hidden" name="package_id"
                       value="<?php echo (int)$package['package_id']; ?>">

                <button type="submit" name="delete_package" class="delete">
                    DELETE PACKAGE
                </button>
            </form>

        </div>

    <?php endwhile; ?>

<?php else: ?>

    <p>No catering packages have been added yet.</p>

<?php endif; ?>

</body>
</html>
