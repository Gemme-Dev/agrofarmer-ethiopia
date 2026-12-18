```php
<?php
require_once __DIR__ . "/config/database.php";

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

$search = trim($_GET['search'] ?? '');
$prices = [];
$database_error = false;

if (strlen($search) > 300) {
    $search = substr($search, 0, 300);
}

if ($search !== '') {
    $stmt = $conn->prepare(
        "SELECT id, crop_name, market_location, price, unit, recorded_at
         FROM market_prices
         WHERE crop_name LIKE ? OR market_location LIKE ?
         ORDER BY recorded_at DESC, id DESC"
    );

    if ($stmt) {
        $term = "%" . $search . "%";
        $stmt->bind_param("ss", $term, $term);
    } else {
        $database_error = true;
    }
} else {
    $stmt = $conn->prepare(
        "SELECT id, crop_name, market_location, price, unit, recorded_at
         FROM market_prices
         ORDER BY recorded_at DESC, id DESC"
    );

    if (!$stmt) {
        $database_error = true;
    }
}

if (!$database_error) {
    if ($stmt->execute()) {
        $result = $stmt->get_result();

        if ($result) {
            $prices = $result->fetch_all(MYSQLI_ASSOC);
            $result->free();
        } else {
            $database_error = true;
        }
    } else {
        $database_error = true;
    }

    $stmt->close();
}

$total_prices = count($prices);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Explore recorded agricultural market prices and crop price information for Ethiopian farmers.">

    <title>Agricultural Market Prices | AgroFarmer Ethiopia</title>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #f7f9f5;
            color: #26352b;
        }

        header {
            background: #123d2a;
            padding: 18px 7%;
        }

        nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .logo {
            font-family: 'Outfit', sans-serif;
            font-size: 25px;
            font-weight: 800;
            color: white;
            text-decoration: none;
        }

        .logo span {
            color: #a7d66b;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 22px;
            flex-wrap: wrap;
        }

        .nav-links a {
            color: #e3eee5;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        .nav-links a:hover {
            color: #a7d66b;
        }

        .hero {
            background: linear-gradient(120deg, #174c32, #286c42);
            color: white;
            text-align: center;
            padding: 75px 20px;
        }

        .hero h1 {
            font-family: 'Outfit', sans-serif;
            font-size: clamp(30px, 5vw, 45px);
            margin-bottom: 15px;
        }

        .hero p {
            max-width: 650px;
            margin: auto;
            color: #e0ede3;
            line-height: 1.8;
            font-size: 15px;
        }

        .container {
            max-width: 1150px;
            margin: 45px auto;
            padding: 0 20px;
        }

        .section-heading {
            margin-bottom: 25px;
        }

        .section-heading h2 {
            font-family: 'Outfit', sans-serif;
            font-size: 27px;
            color: #17452c;
        }

        .section-heading p {
            color: #78847a;
            margin-top: 7px;
            font-size: 14px;
        }

        .search-card {
            background: white;
            padding: 23px;
            border-radius: 13px;
            border: 1px solid #e5ebe3;
            margin-bottom: 25px;
        }

        .search-form {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .search-form input {
            flex: 1;
            min-width: 220px;
            padding: 13px 15px;
            border: 1px solid #dce4dc;
            border-radius: 8px;
            outline: none;
            font-family: inherit;
            font-size: 14px;
        }

        .search-form input:focus {
            border-color: #39844f;
        }

        .search-btn {
            background: #1d6339;
            color: white;
            border: none;
            padding: 13px 22px;
            border-radius: 8px;
            font-family: inherit;
            font-weight: 700;
            cursor: pointer;
        }

        .clear-btn {
            background: #edf2ed;
            color: #385443;
            padding: 13px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
        }

        .results-info {
            margin: 20px 0;
            color: #78847a;
            font-size: 14px;
        }

        .table-card {
            background: white;
            border: 1px solid #e5ebe3;
            border-radius: 13px;
            overflow: hidden;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        th, td {
            text-align: left;
            padding: 17px 20px;
            border-bottom: 1px solid #edf0eb;
            font-size: 14px;
        }

        th {
            background: #f4f8f2;
            color: #637368;
            font-size: 12px;
            text-transform: uppercase;
        }

        td {
            color: #405044;
        }

        .crop-name {
            font-weight: 700;
            color: #1c5030;
        }

        .price {
            font-weight: 800;
            color: #24703c;
            font-size: 15px;
        }

        .unit {
            color: #78847a;
            font-size: 12px;
        }

        .empty {
            text-align: center;
            padding: 55px 20px;
            color: #859087;
        }

        .empty-icon {
            font-size: 40px;
            margin-bottom: 12px;
        }

        .empty h3 {
            color: #365a40;
            margin-bottom: 8px;
            font-family: 'Outfit', sans-serif;
        }

        .notice {
            background: #fff8e8;
            color: #896b2d;
            padding: 15px 18px;
            border-radius: 9px;
            margin-top: 22px;
            font-size: 13px;
            line-height: 1.7;
        }

        .database-error {
            text-align: center;
            padding: 55px 20px;
            color: #a33b32;
            background: #fff;
            border: 1px solid #efc7c2;
            border-radius: 13px;
        }

        footer {
            background: #123d2a;
            color: #dce9df;
            text-align: center;
            padding: 25px 15px;
            margin-top: 65px;
            font-size: 13px;
        }

        @media (max-width: 600px) {
            header {
                padding: 16px 5%;
            }

            .nav-links {
                gap: 13px;
            }

            .hero {
                padding: 55px 18px;
            }

            .search-form {
                flex-direction: column;
            }

            .search-form input {
                min-width: 0;
            }
        }
    </style>
</head>

<body>

<header>
    <nav>
        <a href="index.php" class="logo">
            Agro<span>Farmer.</span>
        </a>

        <div class="nav-links">
            <a href="index.php">Home</a>
            <a href="crops.php">Crops</a>
            <a href="guides.php">Farming Guides</a>
            <a href="market.php">Market Prices</a>
            <a href="farmer/login.php">Farmer Login</a>
        </div>
    </nav>
</header>

<section class="hero">
    <h1>Agricultural Market Prices</h1>

    <p>
        Explore recorded crop prices from agricultural markets
        and access useful market information for farmers.
    </p>
</section>

<main class="container">

    <div class="section-heading">
        <h2>Latest Market Prices</h2>
        <p>Search recorded crop prices by crop name or market location.</p>
    </div>

    <section class="search-card">
        <form method="GET" action="market.php" class="search-form">

            <input
                type="text"
                name="search"
                maxlength="300"
                placeholder="Search crop or market location..."
                value="<?= e($search) ?>"
            >

            <button type="submit" class="search-btn">
                Search Prices
            </button>

            <?php if ($search !== ''): ?>
                <a href="market.php" class="clear-btn">Clear</a>
            <?php endif; ?>

        </form>
    </section>

    <?php if ($database_error): ?>

        <section class="database-error">
            <h3>Unable to Load Market Prices</h3>
            <p>Please try again later.</p>
        </section>

    <?php else: ?>

        <p class="results-info">
            <?= $total_prices ?> price record(s) found.
        </p>

        <section class="table-card">

            <?php if ($total_prices > 0): ?>

                <div class="table-wrapper">
                    <table>

                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Crop Name</th>
                                <th>Market Location</th>
                                <th>Price (ETB)</th>
                                <th>Unit</th>
                                <th>Recorded Date</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php $number = 1; ?>

                            <?php foreach ($prices as $item): ?>

                                <tr>
                                    <td><?= $number++ ?></td>

                                    <td class="crop-name">
                                        <?= e($item['crop_name']) ?>
                                    </td>

                                    <td>
                                        <?= e($item['market_location'] ?: 'Not specified') ?>
                                    </td>

                                    <td class="price">
                                        <?= number_format((float) $item['price'], 2) ?> ETB
                                    </td>

                                    <td class="unit">
                                        Per <?= e($item['unit']) ?>
                                    </td>

                                    <td>
                                        <?php
                                        $timestamp = strtotime($item['recorded_at'] ?? '');
                                        echo $timestamp !== false
                                            ? e(date('d M Y', $timestamp))
                                            : 'Date unavailable';
                                        ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>
                </div>

            <?php else: ?>

                <div class="empty">
                    <div class="empty-icon">🌾</div>

                    <h3>No Market Prices Found</h3>

                    <p>
                        There are currently no matching market price records.
                        Please check again later.
                    </p>
                </div>

            <?php endif; ?>

        </section>

        <div class="notice">
            <strong>Important:</strong> These prices are records entered by the
            administrator. They are not guaranteed to represent current market
            prices. Always confirm prices with your local market before making
            buying or selling decisions.
        </div>

    <?php endif; ?>

</main>

<footer>
    <p>© <?= date('Y') ?> AgroFarmer Ethiopia. All Rights Reserved.</p>
</footer>

</body>
</html>

<?php
$conn->close();
?>
```