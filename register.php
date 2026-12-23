
<?php
session_start();
require_once "db.php";

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $full_name = trim($_POST["full_name"]);
    $username = trim($_POST["username"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];

    // Check empty fields
    if (
        empty($full_name) ||
        empty($username) ||
        empty($email) ||
        empty($phone) ||
        empty($password) ||
        empty($confirm_password)
    ) {
        $message = "Please complete all fields.";
        $message_type = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $message_type = "error";

    } elseif (strlen($password) < 8) {
        $message = "Password must contain at least 8 characters.";
        $message_type = "error";

    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";
        $message_type = "error";

    } else {

        // Check whether username or email already exists
        $check = $conn->prepare(
            "SELECT user_id FROM users WHERE username = ? OR email = ?"
        );

        $check->bind_param("ss", $username, $email);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $message = "Username or email already registered.";
            $message_type = "error";

        } else {

            // Securely hash the password
            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Register customer
            $stmt = $conn->prepare(
                "INSERT INTO users
                (full_name, username, email, phone, password, role)
                VALUES (?, ?, ?, ?, ?, 'customer')"
            );

            $stmt->bind_param(
                "sssss",
                $full_name,
                $username,
                $email,
                $phone,
                $hashed_password
            );

            if ($stmt->execute()) {
                $message = "Registration successful! You can now log in.";
                $message_type = "success";
            } else {
                $message = "Registration failed. Please try again.";
                $message_type = "error";
            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Registration | Seri Permai Caterers</title>

    <link rel="stylesheet" href="assets/style.css">

    <style>
        .register-page {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
            background: #101713;
        }

        .register-box {
            width: 100%;
            max-width: 520px;
            background: #1b251e;
            padding: 40px;
            border-radius: 15px;
            border: 1px solid #a88746;
        }

        .register-box h1 {
            color: #d4b36b;
            text-align: center;
            font-family: 'Cinzel', serif;
            margin-bottom: 10px;
        }

        .register-box p {
            color: #ddd;
            text-align: center;
            margin-bottom: 25px;
        }

        .register-box label {
            display: block;
            color: #eee;
            margin: 14px 0 7px;
        }

        .register-box input {
            width: 100%;
            padding: 13px;
            border: 1px solid #777;
            border-radius: 6px;
            background: #101713;
            color: white;
        }

        .register-box button {
            width: 100%;
            margin-top: 25px;
            padding: 14px;
            border: none;
            border-radius: 6px;
            background: #c6a45d;
            color: #111;
            font-weight: bold;
            cursor: pointer;
        }

        .register-message {
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 6px;
            text-align: center;
        }

        .register-message.success {
            background: #164c31;
            color: white;
        }

        .register-message.error {
            background: #632727;
            color: white;
        }

        .login-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #d4b36b;
        }
    </style>
</head>

<body>

<section class="register-page">

    <div class="register-box">

        <h1>Customer Registration</h1>

        <p>Create your Seri Permai Caterers account.</p>

        <?php if ($message != ""): ?>
            <div class="register-message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <label>Full Name</label>
            <input type="text" name="full_name" required>

            <label>Username</label>
            <input type="text" name="username" required>

            <label>Email Address</label>
            <input type="email" name="email" required>

            <label>Phone Number</label>
            <input type="tel" name="phone" required>

            <label>Password</label>
            <input type="password" name="password" minlength="8" required>

            <label>Confirm Password</label>
            <input type="password" name="confirm_password" minlength="8" required>

            <button type="submit">CREATE ACCOUNT</button>

        </form>

        <a href="login.php" class="login-link">
            Already registered? Login here
        </a>

    </div>

</section>

</body>
</html>
