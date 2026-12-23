
<?php
session_start();
require_once "db.php";

// Check customer login
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "customer") {
    header("Location: login.php");
    exit();
}

// Retrieve active catering packages
$sql = "SELECT * FROM packages WHERE status = 'active' ORDER BY package_id DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Catering Packages | Seri Permai Caterers</title>

    <link rel="stylesheet" href="assets/style.css">

    <style>
        body {
            background: #101713;
            color: white;
            margin: 0;
        }

        .packages-header {
            background: #1b251e;
            padding: 20px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #a88746;
        }

        .packages-header h2 {
            color: #d4b36b;
            font-family: 'Cinzel', serif;
        }

        .back-button {
            color: #111;
            background: #c6a45d;
            padding: 10px 18px;
            text-decoration: none;
            border-radius: 5px;
        }

        .packages-container {
            padding: 50px 7%;
        }

        .packages-container h1 {
            color: #d4b36b;
            font-family: 'Cinzel', serif;
            text-align: center;
            margin-bottom: 12px;
        }

        .packages-intro {
            text-align: center;
            color: #ccc;
            margin-bottom: 40px;
        }

        .package-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
        }

        .package-card {
            background: #1b251e;
            border: 1px solid #665637;
            border-radius: 12px;
            padding: 25px;
        }

        .package-card h3 {
            color: #d4b36b;
        }

        .package-card p {
            color: #ccc;
            line-height: 1.6;
        }

        .package-price {
            color: #d4b36b;
            font-size: 22px;
            font-weight: bold;
        }

        .empty-message {
            text-align: center;
            padding: 40px;
            background: #1b251e;
            border-radius: 10px;
            color: #ccc;
        }

        @media (max-width: 768px) {
            .package-grid {
                grid-template-columns: 1fr;
            }

            .packages-container {
                padding: 30px 20px;
            }
        }
    </style>
</head>

<body>

<header class="packages-header">
    <h2>SERI PERMAI CATERERS</h2>

    <a href="customer_dashboard.php" class="back-button">
        BACK TO DASHBOARD
    </a>
</header>

<main class="packages-container">

    <h1>Our Catering Packages</h1>

    <p class="packages-intro">
        Explore our catering packages for your special occasions.
    </p>

    <?php if ($result && $result->num_rows > 0): ?>

        <div class="package-grid">

            <?php while ($package = $result->fetch_assoc()): ?>

                <div class="package-card">

                    <h3>
                        <?php echo htmlspecialchars($package["package_name"]); ?>
                    </h3>

                    <p>
                        <?php echo htmlspecialchars($package["description"] ?? ""); ?>
                    </p>

                    <div class="package-price">
                        RM <?php echo number_format((float)$package["price"], 2); ?>
                    </div>

                </div>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="empty-message">
            <h3>No Catering Packages Available Yet</h3>

            <p>
                Our catering packages will be updated soon.
                Please check again later.
            </p>
        </div>

    <?php endif; ?>

</main>

</body>
</html>
