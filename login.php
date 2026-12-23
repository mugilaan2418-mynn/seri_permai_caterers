
<?php
session_start();
require_once "db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    if (empty($username) || empty($password)) {

        $message = "Please enter your username and password.";

    } else {

        $stmt = $conn->prepare(
            "SELECT user_id, full_name, username, password, role
             FROM users
             WHERE username = ?"
        );

        $stmt->bind_param("s", $username);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows == 1) {

            $user = $result->fetch_assoc();

            if (password_verify($password, $user["password"])) {

                session_regenerate_id(true);

                $_SESSION["user_id"] = $user["user_id"];
                $_SESSION["full_name"] = $user["full_name"];
                $_SESSION["username"] = $user["username"];
                $_SESSION["role"] = $user["role"];

                // Redirect according to user role
                if ($user["role"] == "customer") {
                    header("Location: customer_dashboard.php");

                } elseif ($user["role"] == "manager") {
                    header("Location: manager_dashboard.php");

                } elseif ($user["role"] == "admin") {
                    header("Location: admin_dashboard.php");

                }

                exit();

            } else {

                $message = "Incorrect username or password.";
            }

        } else {

            $message = "Incorrect username or password.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Seri Permai Caterers</title>

    <link rel="stylesheet" href="assets/style.css">

    <style>
        .login-page {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 30px 20px;
            background: #101713;
        }

        .login-box {
            width: 100%;
            max-width: 450px;
            background: #1b251e;
            padding: 40px;
            border-radius: 15px;
            border: 1px solid #a88746;
        }

        .login-box h1 {
            color: #d4b36b;
            text-align: center;
            font-family: 'Cinzel', serif;
            margin-bottom: 10px;
        }

        .login-box p {
            color: #ddd;
            text-align: center;
            margin-bottom: 25px;
        }

        .login-box label {
            display: block;
            color: #eee;
            margin: 15px 0 7px;
        }

        .login-box input {
            width: 100%;
            padding: 13px;
            border: 1px solid #777;
            border-radius: 6px;
            background: #101713;
            color: white;
        }

        .login-box button {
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

        .login-message {
            background: #632727;
            color: white;
            padding: 12px;
            border-radius: 6px;
            text-align: center;
            margin-bottom: 15px;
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

<section class="login-page">

    <div class="login-box">

        <h1>Welcome Back</h1>

        <p>Login to Seri Permai Caterers</p>

        <?php if ($message != ""): ?>
            <div class="login-message">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <label>Username</label>
            <input type="text" name="username" required>

            <label>Password</label>
            <input type="password" name="password" required>

            <button type="submit">LOGIN</button>

        </form>

        <a href="register.php" class="login-link">
            Don't have an account? Register here
        </a>

    </div>

</section>

</body>
</html>
