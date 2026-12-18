```php
<?php
// Secure session configuration
ini_set("session.use_strict_mode", "1");

session_set_cookie_params([
    "httponly" => true,
    "samesite" => "Lax",
    "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
    "path" => "/"
]);

session_start();

// Admin authorization
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

// Helper for safe HTML output
function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

// Helper for safe date formatting
function formatDate($value, $format = 'd M Y') {
    $timestamp = strtotime((string) $value);

    return $timestamp !== false
        ? date($format, $timestamp)
        : 'Date unavailable';
}

$admin_name = $_SESSION['full_name'] ?? 'Administrator';

$stats = [
    'farmers' => 0,
    'crops' => 0,
    'guides' => 0,
    'market' => 0,
    'messages' => 0
];

$recent_farmers = [];
$recent_messages = [];
$database_error = false;

// Dashboard statistics
$queries = [
    'farmers' => "SELECT COUNT(*) AS total FROM users WHERE role = 'farmer'",
    'crops' => "SELECT COUNT(*) AS total FROM crops",
    'guides' => "SELECT COUNT(*) AS total FROM farming_guides",
    'market' => "SELECT COUNT(*) AS total FROM market_prices",
    'messages' => "SELECT COUNT(*) AS total FROM contact_messages"
];

foreach ($queries as $key => $sql) {
    $result = $conn->query($sql);

    if ($result) {
        $row = $result->fetch_assoc();
        $stats[$key] = (int) ($row['total'] ?? 0);
        $result->free();
    } else {
        $database_error = true;
    }
}

// Recent registered farmers
$result = $conn->query(
    "SELECT full_name, email, created_at
     FROM users
     WHERE role = 'farmer'
     ORDER BY id DESC
     LIMIT 5"
);

if ($result) {
    $recent_farmers = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
} else {
    $database_error = true;
}

// Recent contact messages
$result = $conn->query(
    "SELECT id, full_name, email, subject, created_at
     FROM contact_messages
     ORDER BY id DESC
     LIMIT 5"
);

if ($result) {
    $recent_messages = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
} else {
    $database_error = true;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | AgroFarmer Ethiopia</title>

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

        .admin-profile {
            background: white;
            padding: 11px 17px;
            border-radius: 9px;
            font-size: 13px;
            font-weight: 700;
        }

        .welcome {
            background: linear-gradient(120deg, #174c32, #367b49);
            color: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 27px;
        }

        .welcome h2 {
            font-size: 24px;
            margin-bottom: 9px;
        }

        .welcome p {
            color: #e0ede3;
            font-size: 14px;
            line-height: 1.7;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 23px;
            border-radius: 13px;
            border: 1px solid #e5ebe3;
        }

        .stat-icon {
            font-size: 27px;
            margin-bottom: 12px;
        }

        .stat-card p {
            color: #7c887e;
            font-size: 13px;
        }

        .stat-card h3 {
            color: #1c6037;
            font-size: 29px;
            margin-top: 7px;
        }

        .section-title {
            color: #183d29;
            font-size: 21px;
            margin-bottom: 17px;
        }

        .management-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 17px;
            margin-bottom: 30px;
        }

        .management-card {
            background: white;
            border: 1px solid #e5ebe3;
            border-radius: 12px;
            padding: 22px;
            text-decoration: none;
            transition: .2s;
        }

        .management-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(20, 60, 35, .07);
        }

        .management-card .icon {
            font-size: 28px;
            margin-bottom: 12px;
        }

        .management-card h3 {
            color: #1c5030;
            font-size: 16px;
            margin-bottom: 7px;
        }

        .management-card p {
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
            gap: 12px;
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
            min-width: 500px;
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

        .person-name {
            color: #1c5030;
            font-weight: 700;
        }

        .empty {
            padding: 22px;
            text-align: center;
            color: #859087;
        }

        .message-list {
            display: grid;
            gap: 13px;
        }

        .message-item {
            background: #f8faf7;
            padding: 16px;
            border-radius: 9px;
            border: 1px solid #edf0eb;
        }

        .message-item h3 {
            font-size: 15px;
            color: #1c5030;
            margin-bottom: 6px;
        }

        .message-item p {
            color: #78847a;
            font-size: 12px;
            margin-bottom: 6px;
        }

        .message-item span {
            color: #9aa49c;
            font-size: 11px;
        }

        .database-warning {
            background: #fff8e8;
            border: 1px solid #ead9ad;
            color: #896b2d;
            padding: 15px 18px;
            border-radius: 9px;
            margin-bottom: 25px;
            font-size: 13px;
            line-height: 1.7;
        }

        @media (max-width: 1100px) {
            .stats-grid,
            .management-grid {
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
            .stats-grid,
            .management-grid {
                grid-template-columns: 1fr;
            }

            h1 {
                font-size: 25px;
            }

            .welcome {
                padding: 23px;
            }
        }
    </style>
</head>

<body>

<aside class="sidebar">

    <div class="logo">Agro<span>Farmer.</span></div>

    <a href="dashboard.php" class="nav-link active">Dashboard</a>
    <a href="../index.php" class="nav-link">Visit Website</a>
    <a href="manage-crops.php" class="nav-link">Manage Crops</a>
    <a href="manage-guides.php" class="nav-link">Farming Guides</a>
    <a href="manage-market.php" class="nav-link">Market Prices</a>
    <a href="manage-farmers.php" class="nav-link">Manage Farmers</a>
    <a href="manage-messages.php" class="nav-link">Contact Messages</a>
    <a href="logout.php" class="nav-link">Logout</a>

</aside>

<main class="main">

    <div class="topbar">
        <div>
            <h1>Admin Dashboard</h1>
            <p class="subtitle">Manage your AgroFarmer Ethiopia platform.</p>
        </div>

        <div class="admin-profile">
            Administrator: <?= e($admin_name) ?>
        </div>
    </div>

    <?php if ($database_error): ?>
        <div class="database-warning">
            Some dashboard information could not be loaded.
            Please check your database connection and try again.
        </div>
    <?php endif; ?>

    <section class="welcome">
        <h2>Welcome back, <?= e($admin_name) ?>! 👋</h2>

        <p>
            Manage agricultural resources, registered farmers, market prices
            and website messages from your administration dashboard.
        </p>
    </section>

    <h2 class="section-title">Platform Overview</h2>

    <section class="stats-grid">

        <div class="stat-card">
            <div class="stat-icon">👨‍🌾</div>
            <p>Registered Farmers</p>
            <h3><?= $stats['farmers'] ?></h3>
        </div>

        <div class="stat-card">
            <div class="stat-icon">🌾</div>
            <p>Available Crops</p>
            <h3><?= $stats['crops'] ?></h3>
        </div>

        <div class="stat-card">
            <div class="stat-icon">📚</div>
            <p>Farming Guides</p>
            <h3><?= $stats['guides'] ?></h3>
        </div>

        <div class="stat-card">
            <div class="stat-icon">📈</div>
            <p>Market Price Records</p>
            <h3><?= $stats['market'] ?></h3>
        </div>

        <div class="stat-card">
            <div class="stat-icon">✉️</div>
            <p>Contact Messages</p>
            <h3><?= $stats['messages'] ?></h3>
        </div>

        <div class="stat-card">
            <div class="stat-icon">🌱</div>
            <p>Platform Status</p>
            <h3 style="font-size: 21px;">Active</h3>
        </div>

    </section>

    <h2 class="section-title">Management Center</h2>

    <section class="management-grid">

        <a href="manage-crops.php" class="management-card">
            <div class="icon">🌾</div>
            <h3>Manage Crops</h3>
            <p>Add, edit and remove agricultural crop information.</p>
        </a>

        <a href="manage-guides.php" class="management-card">
            <div class="icon">📚</div>
            <h3>Farming Guides</h3>
            <p>Publish and manage farming knowledge and guides.</p>
        </a>

        <a href="manage-market.php" class="management-card">
            <div class="icon">📈</div>
            <h3>Market Prices</h3>
            <p>Record and update agricultural market prices.</p>
        </a>

        <a href="manage-farmers.php" class="management-card">
            <div class="icon">👨‍🌾</div>
            <h3>Manage Farmers</h3>
            <p>View and manage registered farmer accounts.</p>
        </a>

        <a href="manage-messages.php" class="management-card">
            <div class="icon">✉️</div>
            <h3>Contact Messages</h3>
            <p>Read and manage messages from website visitors.</p>
        </a>

        <a href="../index.php" class="management-card">
            <div class="icon">🌍</div>
            <h3>Visit Website</h3>
            <p>View the public AgroFarmer Ethiopia website.</p>
        </a>

    </section>

    <section class="panel">

        <div class="panel-header">
            <h2>Recently Registered Farmers</h2>
            <a href="manage-farmers.php" class="view-all">View All →</a>
        </div>

        <div class="table-wrapper">
            <table>

                <thead>
                    <tr>
                        <th>Farmer Name</th>
                        <th>Email</th>
                        <th>Registration Date</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($recent_farmers) > 0): ?>

                    <?php foreach ($recent_farmers as $farmer): ?>

                        <tr>
                            <td class="person-name">
                                <?= e($farmer['full_name']) ?>
                            </td>

                            <td><?= e($farmer['email']) ?></td>

                            <td><?= e(formatDate($farmer['created_at'])) ?></td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="3" class="empty">
                            No registered farmers yet.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>
        </div>

    </section>

    <section class="panel">

        <div class="panel-header">
            <h2>Recent Contact Messages</h2>
            <a href="manage-messages.php" class="view-all">View All →</a>
        </div>

        <div class="message-list">

        <?php if (count($recent_messages) > 0): ?>

            <?php foreach ($recent_messages as $item): ?>

                <div class="message-item">

                    <h3>
                        <?= e($item['subject'] ?: 'No subject') ?>
                    </h3>

                    <p>
                        From:
                        <?= e($item['full_name']) ?>
                        (<?= e($item['email']) ?>)
                    </p>

                    <span>
                        <?= e(formatDate($item['created_at'], 'd M Y, H:i')) ?>
                    </span>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p class="empty">No contact messages available yet.</p>

        <?php endif; ?>

        </div>

    </section>

</main>

</body>
</html>

<?php
$conn->close();
?>
```