
<?php
session_start();
require_once "db.php";

// Only Admin can access this page
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "admin"
) {
    header("Location: login.php");
    exit();
}

// Generate security token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "";

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Check security token
    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $message = "Invalid request. Please refresh the page.";
        $messageType = "error";
    } else {

        $action = $_POST["action"] ?? "";

        // CREATE MANAGER ACCOUNT
        if ($action === "create_manager") {

            $full_name = trim($_POST["full_name"] ?? "");
            $username = trim($_POST["username"] ?? "");
            $email = trim($_POST["email"] ?? "");
            $phone = trim($_POST["phone"] ?? "");
            $password = $_POST["password"] ?? "";

            if (
                $full_name === "" ||
                $username === "" ||
                $email === "" ||
                $phone === "" ||
                $password === ""
            ) {
                $message = "Please complete all Manager account fields.";
                $messageType = "error";

            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $message = "Please enter a valid email address.";
                $messageType = "error";

            } elseif (strlen($password) < 8) {
                $message = "Password must contain at least 8 characters.";
                $messageType = "error";

            } else {

                // Check duplicate username or email
                $check = $conn->prepare(
                    "SELECT user_id FROM users
                     WHERE username = ? OR email = ?"
                );

                $check->bind_param("ss", $username, $email);
                $check->execute();
                $duplicate = $check->get_result();

                if ($duplicate->num_rows > 0) {

                    $message = "Username or email already exists.";
                    $messageType = "error";

                } else {

                    $hashedPassword = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $role = "manager";

                    $insert = $conn->prepare(
                        "INSERT INTO users
                        (full_name, username, email, phone, password, role)
                        VALUES (?, ?, ?, ?, ?, ?)"
                    );

                    $insert->bind_param(
                        "ssssss",
                        $full_name,
                        $username,
                        $email,
                        $phone,
                        $hashedPassword,
                        $role
                    );

                    if ($insert->execute()) {
                        $message = "Manager account created successfully.";
                        $messageType = "success";
                    } else {
                        $message = "Unable to create Manager account.";
                        $messageType = "error";
                    }

                    $insert->close();
                }

                $check->close();
            }
        }

        // UPDATE USER ROLE
        elseif ($action === "update_role") {

            $target_id = (int) ($_POST["user_id"] ?? 0);
            $new_role = $_POST["role"] ?? "";

            // Admin can assign Customer or Manager roles.
            // Admin accounts cannot be changed through this form.
            if (!in_array($new_role, ["customer", "manager"], true)) {

                $message = "Invalid role selected.";
                $messageType = "error";

            } elseif ($target_id <= 0) {

                $message = "Invalid user account.";
                $messageType = "error";

            } elseif ($target_id === (int) $_SESSION["user_id"]) {

                $message = "You cannot change your own Admin account role.";
                $messageType = "error";

            } else {

                $update = $conn->prepare(
                    "UPDATE users
                     SET role = ?
                     WHERE user_id = ?
                     AND role IN ('customer', 'manager')"
                );

                $update->bind_param("si", $new_role, $target_id);

                if ($update->execute() && $update->affected_rows >= 0) {
                    $message = "User role updated successfully.";
                    $messageType = "success";
                } else {
                    $message = "Unable to update user role.";
                    $messageType = "error";
                }

                $update->close();
            }
        }
    }
}

// Retrieve all users
$users = $conn->query(
    "SELECT user_id, full_name, username, email, phone, role, created_at
     FROM users
     ORDER BY user_id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>User Management | Seri Permai Caterers</title>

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

        .back-button {
            background: #c6a45d;
            color: #111;
            padding: 10px 18px;
            text-decoration: none;
            border-radius: 5px;
        }

        .container {
            padding: 40px 7%;
        }

        h1, h2 {
            color: #d4b36b;
            font-family: 'Cinzel', serif;
        }

        .intro {
            color: #ccc;
            margin-bottom: 30px;
        }

        .section-card {
            background: #1b251e;
            border: 1px solid #665637;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        label {
            color: #d4b36b;
            font-weight: bold;
        }

        input, select {
            padding: 12px;
            border: 1px solid #665637;
            border-radius: 5px;
            background: #101713;
            color: white;
            width: 100%;
            box-sizing: border-box;
        }

        .submit-button {
            margin-top: 20px;
            padding: 13px 22px;
            background: #c6a45d;
            color: #111;
            border: none;
            border-radius: 5px;
            font-weight: bold;
            cursor: pointer;
        }

        .message {
            padding: 14px;
            border-radius: 5px;
            margin-bottom: 25px;
        }

        .success {
            background: #174d30;
            border: 1px solid #39885a;
        }

        .error {
            background: #662929;
            border: 1px solid #a64a4a;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
            margin-top: 20px;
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

        .role-form {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .role-form select {
            min-width: 110px;
        }

        .role-form button {
            padding: 10px;
            background: #c6a45d;
            color: #111;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }

        .admin-label {
            color: #d4b36b;
            font-weight: bold;
        }

        .note {
            color: #bbb;
            font-size: 13px;
            line-height: 1.6;
        }

        @media (max-width: 650px) {
            .container {
                padding: 25px 18px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .admin-header {
                padding: 15px 20px;
                flex-wrap: wrap;
                gap: 12px;
            }
        }
    </style>
</head>

<body>

<header class="admin-header">

    <h2>SERI PERMAI CATERERS</h2>

    <a href="admin_dashboard.php" class="back-button">
        BACK TO DASHBOARD
    </a>

</header>

<main class="container">

    <h1>User Management</h1>

    <p class="intro">
        Manage registered users and create authorized Manager accounts.
    </p>

    <?php if ($message !== ""): ?>
        <div class="message <?php echo htmlspecialchars($messageType); ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- CREATE MANAGER ACCOUNT -->

    <section class="section-card">

        <h2>Create Manager Account</h2>

        <p class="note">
            Only the Admin can create Manager accounts.
            Manager passwords are securely encrypted before being stored.
        </p>

        <form method="POST" action="admin_users.php">

            <input type="hidden" name="csrf_token"
                value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

            <input type="hidden" name="action" value="create_manager">

            <div class="form-grid">

                <div class="form-group">
                    <label>Manager Full Name</label>
                    <input type="text" name="full_name" required>
                </div>

                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required>
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" required>
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone" required>
                </div>

                <div class="form-group">
                    <label>Initial Password</label>
                    <input type="password" name="password"
                        minlength="8" required>
                </div>

            </div>

            <button type="submit" class="submit-button">
                CREATE MANAGER ACCOUNT
            </button>

        </form>

    </section>

    <!-- REGISTERED USERS -->

    <section class="section-card">

        <h2>Registered Users</h2>

        <p class="note">
            View user information and assign Customer or Manager roles.
            Admin accounts are protected from role changes on this page.
        </p>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($users && $users->num_rows > 0): ?>

                        <?php while ($user = $users->fetch_assoc()): ?>

                            <tr>

                                <td><?php echo (int) $user["user_id"]; ?></td>

                                <td>
                                    <?php echo htmlspecialchars($user["full_name"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($user["username"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($user["email"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($user["phone"]); ?>
                                </td>

                                <td>

                                    <?php if ($user["role"] === "admin"): ?>

                                        <span class="admin-label">Admin</span>

                                    <?php else: ?>

                                        <?php echo htmlspecialchars(ucfirst($user["role"])); ?>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <?php if (
                                        $user["role"] !== "admin" &&
                                        (int) $user["user_id"] !== (int) $_SESSION["user_id"]
                                    ): ?>

                                        <form method="POST" action="admin_users.php"
                                            class="role-form">

                                            <input type="hidden" name="csrf_token"
                                                value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

                                            <input type="hidden" name="action"
                                                value="update_role">

                                            <input type="hidden" name="user_id"
                                                value="<?php echo (int) $user["user_id"]; ?>">

                                            <select name="role">

                                                <option value="customer"
                                                    <?php echo $user["role"] === "customer" ? "selected" : ""; ?>>
                                                    Customer
                                                </option>

                                                <option value="manager"
                                                    <?php echo $user["role"] === "manager" ? "selected" : ""; ?>>
                                                    Manager
                                                </option>

                                            </select>

                                            <button type="submit">SAVE</button>

                                        </form>

                                    <?php else: ?>

                                        <span class="admin-label">Protected</span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7">No users found.</td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

</body>
</html>

<?php
$conn->close();
?>
