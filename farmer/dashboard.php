
<?php

// --------------------------------------------------
// 1. SECURE SESSION CONFIGURATION
// --------------------------------------------------

ini_set("session.use_strict_mode", "1");

session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
    "httponly" => true,
    "samesite" => "Lax"
]);

session_start();

// --------------------------------------------------
// 2. CHECK FARMER LOGIN AND ROLE
// --------------------------------------------------

if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "farmer"
) {
    header("Location: login.php");
    exit;
}

// --------------------------------------------------
// 3. DATABASE CONNECTION
// --------------------------------------------------

require_once __DIR__ . "/../config/database.php";

$user_id = (int) $_SESSION["user_id"];

$full_name = "Farmer";
$email = "";

// --------------------------------------------------
// 4. GET FARMER ACCOUNT INFORMATION
// --------------------------------------------------

$stmt = $conn->prepare(
    "SELECT full_name, email, phone, created_at
     FROM users
     WHERE id = ? AND role = 'farmer'
     LIMIT 1"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$farmer = $result->fetch_assoc();

$stmt->close();

// If account does not exist, destroy session
if (!$farmer) {

    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            "",
            [
                "expires" => time() - 42000,
                "path" => $params["path"],
                "domain" => $params["domain"],
                "secure" => $params["secure"],
                "httponly" => $params["httponly"],
                "samesite" => $params["samesite"] ?? "Lax"
            ]
        );
    }

    session_destroy();

    header("Location: login.php");
    exit;
}

$full_name = $farmer["full_name"];
$email = $farmer["email"];

// --------------------------------------------------
// 5. HELPER FUNCTION FOR SAFE OUTPUT
// --------------------------------------------------

function e($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

// --------------------------------------------------
// 6. GET LATEST MARKET PRICES
// --------------------------------------------------

$market_result = $conn->query(
    "SELECT crop_name, market_location, price, unit, recorded_at
     FROM market_prices
     ORDER BY recorded_at DESC, id DESC
     LIMIT 5"
);

// --------------------------------------------------
// 7. GET LATEST FARMING GUIDES
// --------------------------------------------------

$guides_result = $conn->query(
    "SELECT title, category, created_at
     FROM farming_guides
     ORDER BY id DESC
     LIMIT 5"
);

// --------------------------------------------------
// 8. COUNT AVAILABLE CROPS
// --------------------------------------------------

$crop_result = $conn->query(
    "SELECT COUNT(*) AS total FROM crops"
);

$total_crops = (int) $crop_result->fetch_assoc()["total"];

// --------------------------------------------------
// 9. COUNT FARMING GUIDES
// --------------------------------------------------

$guide_count_result = $conn->query(
    "SELECT COUNT(*) AS total FROM farming_guides"
);

$total_guides = (int) $guide_count_result->fetch_assoc()["total"];

// --------------------------------------------------
// 10. COUNT MARKET RECORDS
// --------------------------------------------------

$market_count_result = $conn->query(
    "SELECT COUNT(*) AS total FROM market_prices"
);

$total_market_records = (int) $market_count_result->fetch_assoc()["total"];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Farmer Dashboard | AgroFarmer Ethiopia</title>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #f4f7f2;
            color: #26352b;
        }

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 245px;
            height: 100vh;
            background: #123d2a;
            padding: 28px 18px;
            color: white;
            overflow-y: auto;
        }

        .logo {
            font-family: 'Outfit', sans-serif;
            font-size: 23px;
            font-weight: 800;
            margin: 0 0 35px 8px;
        }

        .logo span {
            color: #a7d66b;
        }

        .nav-link {
            display: block;
            color: #dce9df;
            text-decoration: none;
            padding: 13px 14px;
            margin-bottom: 7px;
            border-radius: 9px;
            font-size: 14px;
            transition: .2s;
        }

        .nav-link:hover,
        .nav-link.active {
            background: #28583d;
            color: white;
        }

        .main {
            margin-left: 245px;
            padding: 35px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 30px;
        }

        h1, h2, h3 {
            font-family: 'Outfit', sans-serif;
        }

        h1 {
            font-size: 30px;
            color: #183d29;
        }

        .subtitle {
            color: #78847a;
            margin-top: 5px;
            font-size: 14px;
        }

        .logout-btn {
            background: #fff0ee;
            color: #bd3930;
            text-decoration: none;
            padding: 11px 18px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
        }

        .welcome {
            background: linear-gradient(120deg, #174c32, #367b49);
            color: white;
            border-radius: 15px;
            padding: 32px;
            margin-bottom: 25px;
        }

        .welcome h2 {
            font-size: 25px;
            margin-bottom: 10px;
        }

        .welcome p {
            color: #e0ede3;
            font-size: 14px;
            line-height: 1.7;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 28px;
        }

        .stat-card {
            background: white;
            padding: 23px;
            border-radius: 13px;
            border: 1px solid #e5ebe3;
        }

        .stat-card p {
            color: #7c887e;
            font-size: 13px;
        }

        .stat-card h3 {
            color: #1c6037;
            font-size: 29px;
            margin-top: 8px;
        }

        .section-title {
            font-size: 21px;
            color: #183d29;
            margin-bottom: 17px;
        }

        .quick-links {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 30px;
        }

        .quick-card {
            background: white;
            padding: 23px;
            border-radius: 13px;
            border: 1px solid #e5ebe3;
            text-decoration: none;
            transition: .2s;
        }

        .quick-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(20, 60, 35, .07);
        }

        .quick-icon {
            font-size: 30px;
            margin-bottom: 12px;
        }

        .quick-card h3 {
            color: #1c5030;
            font-size: 17px;
            margin-bottom: 7px;
        }

        .quick-card p {
            color: #78847a;
            font-size: 12px;
            line-height: 1.6;
        }

        .panel {
            background: white;
            border-radius: 13px;
            padding: 24px;
            border: 1px solid #e5ebe3;
            margin-bottom: 25px;
        }

        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 18px;
        }

        .panel-header h2 {
            color: #183d29;
            font-size: 20px;
        }

        .view-all {
            color: #267341;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 550px;
        }

        th, td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid #edf0eb;
            font-size: 13px;
        }

        th {
            color: #738074;
            font-size: 11px;
            text-transform: uppercase;
            background: #f8faf7;
        }

        td {
            color: #405044;
        }

        .price {
            color: #24703c;
            font-weight: 800;
        }

        .guide-item {
            padding: 15px 0;
            border-bottom: 1px solid #edf0eb;
        }

        .guide-item:last-child {
            border-bottom: none;
        }

        .guide-item h3 {
            color: #1c5030;
            font-size: 16px;
            margin-bottom: 7px;
        }

        .guide-item p {
            color: #78847a;
            font-size: 12px;
        }

        .account-details {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .account-item {
            background: #f8faf7;
            padding: 16px;
            border-radius: 9px;
        }

        .account-item p {
            color: #7c887e;
            font-size: 12px;
            margin-bottom: 6px;
        }

        .account-item strong {
            color: #365a40;
            font-size: 14px;
            overflow-wrap: anywhere;
        }

        .empty {
            padding: 20px 0;
            text-align: center;
            color: #859087;
            font-size: 13px;
        }

        @media (max-width: 1000px) {
            .stats,
            .quick-links {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 800px) {
            .sidebar {
                position: static;
                width: 100%;
                height: auto;
                padding: 15px;
            }

            .logo {
                margin-bottom: 15px;
            }

            .main {
                margin-left: 0;
                padding: 20px 14px;
            }
        }

        @media (max-width: 550px) {
            .stats,
            .quick-links,
            .account-details {
                grid-template-columns: 1fr;
            }

            .welcome {
                padding: 23px;
            }

            .welcome h2 {
                font-size: 21px;
            }

            h1 {
                font-size: 25px;
            }
        }

    </style>

</head>

<body>

<aside class="sidebar">

    <div class="logo">Agro<span>Farmer.</span></div>

    <a href="dashboard.php" class="nav-link active">Dashboard</a>
    <a href="../index.php" class="nav-link">Home</a>
    <a href="../crops.php" class="nav-link">Explore Crops</a>
    <a href="../guides.php" class="nav-link">Farming Guides</a>
    <a href="../market.php" class="nav-link">Market Prices</a>
    <a href="#account" class="nav-link">My Account</a>
    <a href="logout.php" class="nav-link">Logout</a>

</aside>

<main class="main">

    <div class="topbar">

        <div>
            <h1>Farmer Dashboard</h1>
            <p class="subtitle">Your agricultural information and resources.</p>
        </div>

        <a href="logout.php" class="logout-btn">Logout</a>

    </div>

    <section class="welcome">

        <h2>
            Welcome, <?= e($full_name) ?>! 🌱
        </h2>

        <p>
            Welcome to AgroFarmer Ethiopia. Explore farming resources,
            learn better agricultural practices and check recorded
            market prices to support your farming activities.
        </p>

    </section>

    <section class="stats">

        <div class="stat-card">
            <p>Available Crops</p>
            <h3><?= $total_crops ?></h3>
        </div>

        <div class="stat-card">
            <p>Farming Guides</p>
            <h3><?= $total_guides ?></h3>
        </div>

        <div class="stat-card">
            <p>Market Price Records</p>
            <h3><?= $total_market_records ?></h3>
        </div>

    </section>

    <h2 class="section-title">Quick Access</h2>

    <section class="quick-links">

        <a href="../crops.php" class="quick-card">
            <div class="quick-icon">🌾</div>
            <h3>Explore Crops</h3>
            <p>Discover crop information and growing seasons.</p>
        </a>

        <a href="../guides.php" class="quick-card">
            <div class="quick-icon">📚</div>
            <h3>Farming Guides</h3>
            <p>Read agricultural knowledge and practical guides.</p>
        </a>

        <a href="../market.php" class="quick-card">
            <div class="quick-icon">📈</div>
            <h3>Market Prices</h3>
            <p>Explore recorded agricultural market prices.</p>
        </a>

    </section>

    <section class="panel">

        <div class="panel-header">
            <h2>Latest Market Prices</h2>
            <a href="../market.php" class="view-all">View All →</a>
        </div>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Crop</th>
                        <th>Market</th>
                        <th>Price</th>
                        <th>Date</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($market_result && $market_result->num_rows > 0): ?>

                    <?php while ($market = $market_result->fetch_assoc()): ?>

                        <tr>

                            <td><?= e($market["crop_name"]) ?></td>

                            <td>
                                <?= e($market["market_location"] ?? "Not specified") ?>
                            </td>

                            <td class="price">
                                <?= number_format((float)$market["price"], 2) ?>
                                ETB / <?= e($market["unit"]) ?>
                            </td>

                            <td>
                                <?= e(date("d M Y", strtotime($market["recorded_at"]))) ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" class="empty">
                            No market price records available yet.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <section class="panel">

        <div class="panel-header">
            <h2>Latest Farming Guides</h2>
            <a href="../guides.php" class="view-all">View All →</a>
        </div>

        <?php if ($guides_result && $guides_result->num_rows > 0): ?>

            <?php while ($guide = $guides_result->fetch_assoc()): ?>

                <div class="guide-item">

                    <h3><?= e($guide["title"]) ?></h3>

                    <p>
                        <?= e($guide["category"] ?? "General Agriculture") ?>
                        ·
                        <?= e(date("d M Y", strtotime($guide["created_at"]))) ?>
                    </p>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <p class="empty">No farming guides available yet.</p>

        <?php endif; ?>

    </section>

    <section class="panel" id="account">

        <div class="panel-header">
            <h2>My Account Information</h2>
        </div>

        <div class="account-details">

            <div class="account-item">
                <p>Full Name</p>
                <strong><?= e($farmer["full_name"]) ?></strong>
            </div>

            <div class="account-item">
                <p>Email Address</p>
                <strong><?= e($farmer["email"]) ?></strong>
            </div>

            <div class="account-item">
                <p>Phone Number</p>
                <strong><?= e($farmer["phone"] ?: "Not provided") ?></strong>
            </div>

            <div class="account-item">
                <p>Registration Date</p>
                <strong>
                    <?= e(date("d M Y", strtotime($farmer["created_at"]))) ?>
                </strong>
            </div>

        </div>

    </section>

</main>

</body>
</html>

<?php
$conn->close();
?>
