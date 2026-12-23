
<?php
session_start();

// Check whether the user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// Only customers can access this page
if ($_SESSION["role"] !== "customer") {
    header("Location: login.php");
    exit();
}

$customer_name = $_SESSION["full_name"];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Dashboard | Seri Permai Caterers</title>

    <link rel="stylesheet" href="assets/style.css">

    <style>
        .dashboard-page {
            min-height: 100vh;
            background: #101713;
            color: white;
        }

        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 7%;
            background: #1b251e;
            border-bottom: 1px solid #a88746;
        }

        .dashboard-header h2 {
            color: #d4b36b;
            font-family: 'Cinzel', serif;
        }

        .logout-button {
            color: #111;
            background: #c6a45d;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
        }

        .dashboard-content {
            padding: 50px 7%;
        }

        .welcome-section {
            margin-bottom: 40px;
        }

        .welcome-section h1 {
            color: #d4b36b;
            font-family: 'Cinzel', serif;
            margin-bottom: 12px;
        }

        .welcome-section p {
            color: #ccc;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 22px;
        }

        .dashboard-card {
            background: #1b251e;
            border: 1px solid #665637;
            border-radius: 12px;
            padding: 30px;
            text-decoration: none;
            color: white;
            transition: 0.3s;
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
            border-color: #d4b36b;
        }

        .dashboard-card h3 {
            color: #d4b36b;
            margin-bottom: 12px;
        }

        .dashboard-card p {
            color: #ccc;
            line-height: 1.6;
        }

        .dashboard-footer {
            text-align: center;
            padding: 25px;
            color: #aaa;
        }

        @media (max-width: 768px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }

            .dashboard-header {
                padding: 20px;
            }

            .dashboard-content {
                padding: 30px 20px;
            }
        }
    </style>

</head>

<body>

<div class="dashboard-page">

    <header class="dashboard-header">

        <h2>SERI PERMAI CATERERS</h2>

        <a href="logout.php" class="logout-button">
            LOGOUT
        </a>

    </header>

    <main class="dashboard-content">

        <section class="welcome-section">

            <h1>Welcome, <?php echo htmlspecialchars($customer_name); ?>!</h1>

            <p>
                Welcome to your customer dashboard.
                Manage your catering orders and special events here.
            </p>

        </section>

        <section class="dashboard-grid">

        <a href="customer_packages.php" class="dashboard-card">

                <h3>Browse Catering Packages</h3>

                <p>
                    Explore our catering packages and discover
                    suitable options for your special occasions.
                </p>

            </a>

         <a href="customer_menu.php" class="dashboard-card">

                <h3>Food Menus and Prices</h3>

                <p>
                    View our available food selections and
                    catering menu information.
                </p>

            </a>

            <a href="my_orders.php" class="dashboard-card">

                <h3>My Orders</h3>

                <p>
                    View your catering orders and booking details.
                </p>

            </a>

            <a href="#" class="dashboard-card">

                <h3>Event Date Availability</h3>

                <p>
                    Check whether your preferred event date
                    is available before booking.
                </p>

            </a>

            <a href="customer_payment.php" class="dashboard-card">

                <h3>Payment Status</h3>

                <p>
                    View your payment information and
                    submitted receipt verification status.
                </p>

            </a>

            <a href="contact.php" class="dashboard-card">

                <h3>Contact Us</h3>

                <p>
                    Contact Seri Permai Caterers for enquiries
                    about your catering requirements.
                </p>

            </a>

        </section>

    </main>

    <footer class="dashboard-footer">

        &copy; <?php echo date("Y"); ?>
        Seri Permai Caterers. All Rights Reserved.

    </footer>

</div>

</body>
</html>
