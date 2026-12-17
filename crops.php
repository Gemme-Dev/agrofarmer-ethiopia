
<?php
require_once __DIR__ . "/config/database.php";

$stmt = $conn->prepare(
    "SELECT id, crop_name, description, planting_season, harvest_season, image
     FROM crops ORDER BY crop_name ASC"
);
$stmt->execute();
$crops = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ethiopian Crops | Agrofarmer Ethiopia</title>
    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        body {
            background: #f4f7f2;
            font-family: Arial, sans-serif;
            margin: 0;
        }

        .page-header {
            background: #245b35;
            color: white;
            text-align: center;
            padding: 55px 20px;
        }

        .page-header h1 {
            font-size: 38px;
        }

        .crops-container {
            max-width: 1150px;
            margin: 40px auto;
            padding: 20px;
        }

        .crops-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 25px;
        }

        .crop-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 18px rgba(0,0,0,.08);
        }

        .crop-image {
            width: 100%;
            height: 190px;
            object-fit: cover;
            background: #e5eee5;
        }

        .crop-content {
            padding: 22px;
        }

        .crop-content h2 {
            color: #245b35;
        }

        .crop-content p {
            line-height: 1.6;
            color: #66736a;
        }

        .crop-content strong {
            color: #245b35;
        }

        .back-button {
            display: inline-block;
            margin: 20px 0;
            padding: 12px 22px;
            background: #245b35;
            color: white;
            text-decoration: none;
            border-radius: 7px;
        }

        .no-crops {
            text-align: center;
            background: white;
            padding: 35px;
            border-radius: 10px;
        }
    </style>
</head>

<body>

<header class="page-header">
    <h1>Explore Ethiopian Crops</h1>
    <p>Discover crops cultivated across Ethiopia.</p>
</header>

<main class="crops-container">

    <a href="index.php" class="back-button">← Back to Homepage</a>

    <div class="crops-grid">

        <?php if ($crops->num_rows > 0): ?>

            <?php while ($crop = $crops->fetch_assoc()): ?>

                <article class="crop-card">

                    <?php if (!empty($crop["image"])): ?>
                        <img
                            class="crop-image"
                            src="uploads/<?= htmlspecialchars($crop["image"]) ?>"
                            alt="<?= htmlspecialchars($crop["crop_name"]) ?>"
                        >
                    <?php else: ?>
                        <div class="crop-image"
                             style="display:flex;align-items:center;justify-content:center;font-size:65px;">
                            🌾
                        </div>
                    <?php endif; ?>

                    <div class="crop-content">

                        <h2>
                            <?= htmlspecialchars($crop["crop_name"]) ?>
                        </h2>

                        <p>
                            <?= htmlspecialchars($crop["description"] ?? "") ?>
                        </p>

                        <p>
                            <strong>Planting season:</strong><br>
                            <?= htmlspecialchars($crop["planting_season"] ?? "Not specified") ?>
                        </p>

                        <p>
                            <strong>Harvest season:</strong><br>
                            <?= htmlspecialchars($crop["harvest_season"] ?? "Not specified") ?>
                        </p>

                    </div>

                </article>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="no-crops">
                <h2>No crops available yet.</h2>
                <p>Crop information will appear here when added.</p>
            </div>

        <?php endif; ?>

    </div>

</main>

</body>
</html>

<?php
$stmt->close();
?>
