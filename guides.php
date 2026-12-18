```php
<?php
require_once __DIR__ . "/config/database.php";

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

$search = trim($_GET['search'] ?? '');
$guides = [];
$database_error = false;

if (strlen($search) > 300) {
    $search = substr($search, 0, 300);
}

if ($search !== '') {
    $stmt = $conn->prepare(
        "SELECT id, title, category, content, image, created_at
         FROM farming_guides
         WHERE title LIKE ? OR category LIKE ? OR content LIKE ?
         ORDER BY id DESC"
    );

    if ($stmt) {
        $term = "%" . $search . "%";
        $stmt->bind_param("sss", $term, $term, $term);
    } else {
        $database_error = true;
    }
} else {
    $stmt = $conn->prepare(
        "SELECT id, title, category, content, image, created_at
         FROM farming_guides
         ORDER BY id DESC"
    );

    if (!$stmt) {
        $database_error = true;
    }
}

if (!$database_error) {
    if ($stmt->execute()) {
        $result = $stmt->get_result();

        if ($result) {
            $guides = $result->fetch_all(MYSQLI_ASSOC);
            $result->free();
        } else {
            $database_error = true;
        }
    } else {
        $database_error = true;
    }

    $stmt->close();
}

$total_guides = count($guides);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Explore practical farming guides and agricultural knowledge for Ethiopian farmers.">

    <title>Farming Guides | AgroFarmer Ethiopia</title>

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

        .guides-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 24px;
        }

        .guide-card {
            background: white;
            border-radius: 13px;
            overflow: hidden;
            border: 1px solid #e5ebe3;
            transition: transform .2s, box-shadow .2s;
        }

        .guide-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px rgba(20, 60, 35, .08);
        }

        .guide-image,
        .guide-placeholder {
            width: 100%;
            height: 205px;
            object-fit: cover;
            display: block;
            background: #e8f0e6;
        }

        .guide-placeholder {
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 60px;
        }

        .guide-content {
            padding: 22px;
        }

        .category {
            display: inline-block;
            background: #e9f5e8;
            color: #28723e;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            margin-bottom: 13px;
        }

        .guide-content h3 {
            font-family: 'Outfit', sans-serif;
            font-size: 20px;
            color: #1c5030;
            margin-bottom: 12px;
        }

        .guide-description {
            color: #718075;
            font-size: 13px;
            line-height: 1.8;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .guide-date {
            border-top: 1px solid #edf0eb;
            margin-top: 18px;
            padding-top: 14px;
            color: #89958b;
            font-size: 12px;
        }

        .empty,
        .database-error {
            background: white;
            border: 1px solid #e5ebe3;
            border-radius: 13px;
            text-align: center;
            padding: 60px 20px;
            color: #859087;
        }

        .empty-icon {
            font-size: 45px;
            margin-bottom: 12px;
        }

        .empty h3 {
            color: #365a40;
            font-family: 'Outfit', sans-serif;
            margin-bottom: 8px;
        }

        .database-error {
            color: #a33b32;
            border-color: #efc7c2;
        }

        footer {
            background: #123d2a;
            color: #dce9df;
            text-align: center;
            padding: 25px 15px;
            margin-top: 65px;
            font-size: 13px;
        }

        @media (max-width: 900px) {
            .guides-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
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

            .guides-grid {
                grid-template-columns: 1fr;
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
    <h1>Farming Knowledge and Guides</h1>

    <p>
        Discover useful agricultural knowledge, farming techniques
        and practical guides to support Ethiopian farmers.
    </p>
</section>

<main class="container">

    <div class="section-heading">
        <h2>Explore Farming Guides</h2>
        <p>Learn from the agricultural information published on our platform.</p>
    </div>

    <section class="search-card">
        <form method="GET" action="guides.php" class="search-form">

            <input
                type="text"
                name="search"
                maxlength="300"
                placeholder="Search by title, category or content..."
                value="<?= e($search) ?>"
            >

            <button type="submit" class="search-btn">
                Search Guides
            </button>

            <?php if ($search !== ''): ?>
                <a href="guides.php" class="clear-btn">Clear</a>
            <?php endif; ?>

        </form>
    </section>

    <?php if ($database_error): ?>

        <section class="database-error">
            <h3>Unable to Load Farming Guides</h3>
            <p>Please try again later.</p>
        </section>

    <?php else: ?>

        <p class="results-info">
            <?= $total_guides ?> farming guide(s) found.
        </p>

        <?php if ($total_guides > 0): ?>

            <section class="guides-grid">

                <?php foreach ($guides as $guide): ?>

                    <article class="guide-card">

                        <?php
                        $image_path = "";
                        $image_name = basename((string) ($guide['image'] ?? ''));

                        if (
                            $image_name !== '' &&
                            preg_match('/\A[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp|gif)\z/i', $image_name)
                        ) {
                            $candidate = __DIR__ . "/uploads/" . $image_name;

                            if (is_file($candidate)) {
                                $image_path = "uploads/" . rawurlencode($image_name);
                            }
                        }
                        ?>

                        <?php if ($image_path !== ''): ?>

                            <img
                                src="<?= e($image_path) ?>"
                                alt="<?= e($guide['title']) ?>"
                                class="guide-image"
                                loading="lazy"
                            >

                        <?php else: ?>

                            <div class="guide-placeholder">🌱</div>

                        <?php endif; ?>

                        <div class="guide-content">

                            <span class="category">
                                <?= e($guide['category'] ?: 'General Agriculture') ?>
                            </span>

                            <h3><?= e($guide['title']) ?></h3>

                            <p class="guide-description"><?= e($guide['content']) ?></p>

                            <div class="guide-date">
                                Published:
                                <?php
                                $timestamp = strtotime($guide['created_at'] ?? '');
                                echo $timestamp !== false ? date('d M Y', $timestamp) : 'Date unavailable';
                                ?>
                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            </section>

        <?php else: ?>

            <section class="empty">
                <div class="empty-icon">🌾</div>

                <h3>No Farming Guides Found</h3>

                <p>
                    No matching farming guides are available.
                    Please check again later.
                </p>
            </section>

        <?php endif; ?>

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