
<?php
ini_set("session.use_strict_mode", "1");

$isHttps = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";

session_set_cookie_params([
    "httponly" => true,
    "secure" => $isHttps,
    "samesite" => "Lax",
    "path" => "/"
]);

session_start();

if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "admin"
) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$error = "";
$success = "";
$prices = [];
$statistics = [
    "total" => 0,
    "crops" => 0,
    "markets" => 0
];

$editPrice = null;
$databaseError = false;

$allowedUnits = ["kg", "quintal", "ton", "liter", "piece"];

// CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// ADD, UPDATE OR DELETE MARKET PRICE
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submittedToken = $_POST["csrf_token"] ?? "";

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION["csrf_token"], $submittedToken)
    ) {
        $error = "Invalid request. Please refresh the page and try again.";
    } else {

        // Rotate token after a valid submission.
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

        $action = $_POST["action"] ?? "";

        // ADD OR UPDATE
        if ($action === "save") {

            $id = filter_var(
                $_POST["price_id"] ?? 0,
                FILTER_VALIDATE_INT
            );

            $id = $id !== false ? $id : 0;

            $cropName = trim($_POST["crop_name"] ?? "");
            $location = trim($_POST["market_location"] ?? "");
            $priceInput = trim($_POST["price"] ?? "");
            $unit = $_POST["unit"] ?? "kg";

            if (
                $cropName === "" ||
                $location === "" ||
                $priceInput === ""
            ) {
                $error = "Please complete all required fields.";
            } elseif (
                strlen($cropName) > 150 ||
                strlen($location) > 150
            ) {
                $error = "Crop name and market location must not exceed 150 characters.";
            } elseif (
                !is_numeric($priceInput) ||
                !is_finite((float)$priceInput) ||
                (float)$priceInput < 0 ||
                (float)$priceInput > 999999999999
            ) {
                $error = "Please enter a valid non-negative price.";
            } elseif (!in_array($unit, $allowedUnits, true)) {
                $error = "Please select a valid unit.";
            } elseif ($id < 0) {
                $error = "Invalid market price selected.";
            } else {

                $price = (float)$priceInput;

                if ($id > 0) {

                    $stmt = $conn->prepare(
                        "UPDATE market_prices
                         SET crop_name = ?,
                             market_location = ?,
                             price = ?,
                             unit = ?
                         WHERE id = ?"
                    );

                    if ($stmt) {

                        $stmt->bind_param(
                            "ssdsi",
                            $cropName,
                            $location,
                            $price,
                            $unit,
                            $id
                        );

                        if ($stmt->execute()) {
                            if ($stmt->affected_rows >= 0) {
                                $success = "Market price updated successfully!";
                            }
                        } else {
                            $error = "Could not update market price.";
                        }

                        $stmt->close();

                    } else {
                        $error = "Database error. Could not prepare the update.";
                    }

                } else {

                    $stmt = $conn->prepare(
                        "INSERT INTO market_prices
                         (crop_name, market_location, price, unit)
                         VALUES (?, ?, ?, ?)"
                    );

                    if ($stmt) {

                        $stmt->bind_param(
                            "ssds",
                            $cropName,
                            $location,
                            $price,
                            $unit
                        );

                        if ($stmt->execute()) {
                            $success = "Market price added successfully!";
                        } else {
                            $error = "Could not add market price.";
                        }

                        $stmt->close();

                    } else {
                        $error = "Database error. Could not prepare the insert.";
                    }
                }
            }
        }

        // DELETE
        elseif ($action === "delete") {

            $id = filter_var(
                $_POST["price_id"] ?? null,
                FILTER_VALIDATE_INT
            );

            if ($id !== false && $id !== null && $id > 0) {

                $stmt = $conn->prepare(
                    "DELETE FROM market_prices WHERE id = ?"
                );

                if ($stmt) {

                    $stmt->bind_param("i", $id);

                    if ($stmt->execute()) {

                        if ($stmt->affected_rows > 0) {
                            $success = "Market price deleted successfully!";
                        } else {
                            $error = "Market price not found.";
                        }

                    } else {
                        $error = "Could not delete market price.";
                    }

                    $stmt->close();

                } else {
                    $error = "Database error. Could not prepare the delete.";
                }

            } else {
                $error = "Invalid market price selected.";
            }
        } else {
            $error = "Invalid action.";
        }
    }
}

// LOAD RECORD FOR EDITING
if (isset($_GET["edit"])) {

    $editId = filter_var($_GET["edit"], FILTER_VALIDATE_INT);

    if ($editId !== false && $editId !== null && $editId > 0) {

        $stmt = $conn->prepare(
            "SELECT id, crop_name, market_location, price, unit
             FROM market_prices
             WHERE id = ?"
        );

        if ($stmt) {

            $stmt->bind_param("i", $editId);

            if ($stmt->execute()) {

                $result = $stmt->get_result();
                $editPrice = $result->fetch_assoc();
                $result->free();

                if (!$editPrice) {
                    $error = "Market price record not found.";
                }

            } else {
                $databaseError = true;
            }

            $stmt->close();

        } else {
            $databaseError = true;
        }

    } else {
        $error = "Invalid market price ID.";
    }
}

// GET ALL MARKET PRICES
$pricesResult = $conn->query(
    "SELECT id, crop_name, market_location, price, unit, recorded_at
     FROM market_prices
     ORDER BY recorded_at DESC, id DESC"
);

if ($pricesResult) {

    while ($record = $pricesResult->fetch_assoc()) {
        $prices[] = $record;
    }

    $pricesResult->free();

} else {
    $databaseError = true;
}

// GET STATISTICS
$statisticsResult = $conn->query(
    "SELECT COUNT(*) AS total,
            COUNT(DISTINCT crop_name) AS crops,
            COUNT(DISTINCT market_location) AS markets
     FROM market_prices"
);

if ($statisticsResult) {

    $statistics = $statisticsResult->fetch_assoc();

    $statisticsResult->free();

    if (!$statistics) {
        $statistics = [
            "total" => 0,
            "crops" => 0,
            "markets" => 0
        ];
        $databaseError = true;
    }

} else {
    $databaseError = true;
}

$totalPrices = count($prices);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="Manage agricultural market prices in Agrofarmer Ethiopia.">

    <title>Market Price Management | Agrofarmer Ethiopia</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f3f7f1;
            color: #26352a;
            font-family: Arial, sans-serif;
        }

        .navbar {
            background: #174d2b;
            color: white;
            padding: 18px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        .navbar a {
            color: white;
            text-decoration: none;
            margin-left: 15px;
        }

        .container {
            width: 92%;
            max-width: 1200px;
            margin: 35px auto;
        }

        h1, h2 {
            color: #174d2b;
        }

        .heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-top: 25px;
        }

        .stat {
            background: white;
            padding: 22px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,.05);
        }

        .stat strong {
            display: block;
            color: #237a3b;
            font-size: 25px;
            margin-top: 8px;
        }

        .panel {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-top: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,.05);
        }

        .panel h2 {
            margin-top: 0;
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

        .full {
            grid-column: 1 / -1;
        }

        input, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccd5ce;
            border-radius: 7px;
            font-size: 15px;
        }

        button, .btn {
            display: inline-block;
            border: none;
            border-radius: 6px;
            padding: 11px 17px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
        }

        .btn-primary {
            background: #237a3b;
            color: white;
        }

        .btn-edit {
            background: #e7a72e;
            color: #222;
        }

        .btn-delete {
            background: #c93636;
            color: white;
        }

        .btn-cancel {
            background: #68756b;
            color: white;
        }

        .actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .message {
            padding: 13px;
            border-radius: 7px;
            margin: 15px 0;
        }

        .success {
            background: #e1f5e5;
            color: #17652c;
        }

        .error {
            background: #ffe5e5;
            color: #a32121;
        }

        .database-error {
            background: #fff0d9;
            color: #815000;
            padding: 13px;
            border-radius: 7px;
            margin: 15px 0;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 750px;
            border-collapse: collapse;
        }

        th, td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #e5e9e5;
        }

        th {
            background: #edf4ed;
            color: #174d2b;
        }

        .price-value {
            color: #237a3b;
            font-weight: bold;
        }

        @media(max-width: 650px) {
            .form-grid,
            .stats {
                grid-template-columns: 1fr;
            }

            .full {
                grid-column: auto;
            }

            .panel {
                padding: 16px;
            }

            .navbar nav {
                display: flex;
                flex-wrap: wrap;
                gap: 10px;
            }

            .navbar a {
                margin-left: 0;
            }
        }
    </style>

</head>

<body>

<header class="navbar">

    <strong>🌱 Agrofarmer Ethiopia | Admin</strong>

    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="manage-crops.php">Crops</a>
        <a href="manage-guides.php">Guides</a>
        <a href="manage-market.php">Market Prices</a>
        <a href="logout.php">Logout</a>
    </nav>

</header>

<main class="container">

    <div class="heading">

        <div>
            <h1>Market Price Management</h1>
            <p>Manage agricultural prices from different markets.</p>
        </div>

    </div>

    <?php if ($success): ?>
        <div class="message success">
            <?php echo e($success); ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="message error">
            <?php echo e($error); ?>
        </div>
    <?php endif; ?>

    <?php if ($databaseError): ?>
        <div class="database-error">
            Some market price information could not be loaded. Please check your database connection.
        </div>
    <?php endif; ?>

    <!-- STATISTICS -->

    <section class="stats">

        <div class="stat">
            Total Price Records
            <strong><?php echo (int)$statistics["total"]; ?></strong>
        </div>

        <div class="stat">
            Different Crops
            <strong><?php echo (int)$statistics["crops"]; ?></strong>
        </div>

        <div class="stat">
            Market Locations
            <strong><?php echo (int)$statistics["markets"]; ?></strong>
        </div>

    </section>

    <!-- ADD OR EDIT PRICE -->

    <section class="panel">

        <h2>
            <?php echo $editPrice ? "Edit Market Price" : "Add New Market Price"; ?>
        </h2>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo e($_SESSION["csrf_token"]); ?>"
            >

            <input type="hidden" name="action" value="save">

            <input
                type="hidden"
                name="price_id"
                value="<?php echo (int)($editPrice["id"] ?? 0); ?>"
            >

            <div class="form-grid">

                <div class="form-group">

                    <label for="crop_name">Crop Name *</label>

                    <input
                        type="text"
                        id="crop_name"
                        name="crop_name"
                        placeholder="Example: Coffee"
                        maxlength="150"
                        value="<?php echo e($editPrice["crop_name"] ?? ""); ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="market_location">Market Location *</label>

                    <input
                        type="text"
                        id="market_location"
                        name="market_location"
                        placeholder="Example: Jimma Market"
                        maxlength="150"
                        value="<?php echo e($editPrice["market_location"] ?? ""); ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="price">Price (ETB) *</label>

                    <input
                        type="number"
                        id="price"
                        name="price"
                        min="0"
                        max="999999999999"
                        step="0.01"
                        placeholder="Example: 150.00"
                        value="<?php echo e($editPrice["price"] ?? ""); ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="unit">Unit *</label>

                    <select id="unit" name="unit" required>

                        <?php
                        $units = [
                            "kg" => "Kilogram (kg)",
                            "quintal" => "Quintal",
                            "ton" => "Ton",
                            "liter" => "Liter",
                            "piece" => "Piece"
                        ];

                        $selectedUnit = $editPrice["unit"] ?? "kg";

                        foreach ($units as $value => $label):
                        ?>

                            <option
                                value="<?php echo e($value); ?>"
                                <?php echo $selectedUnit === $value ? "selected" : ""; ?>
                            >
                                <?php echo e($label); ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="form-group full">

                    <div class="actions">

                        <button type="submit" class="btn-primary">
                            <?php echo $editPrice ? "Update Price" : "Add Market Price"; ?>
                        </button>

                        <?php if ($editPrice): ?>

                            <a href="manage-market.php" class="btn btn-cancel">
                                Cancel Editing
                            </a>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        </form>

    </section>

    <!-- MARKET PRICE TABLE -->

    <section class="panel">

        <h2>All Market Price Records</h2>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Crop Name</th>
                        <th>Market Location</th>
                        <th>Price</th>
                        <th>Unit</th>
                        <th>Recorded Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($totalPrices > 0): ?>

                    <?php foreach ($prices as $record): ?>

                        <tr>

                            <td><?php echo (int)$record["id"]; ?></td>

                            <td>
                                <strong><?php echo e($record["crop_name"]); ?></strong>
                            </td>

                            <td><?php echo e($record["market_location"]); ?></td>

                            <td class="price-value">
                                ETB <?php echo number_format((float)$record["price"], 2); ?>
                            </td>

                            <td><?php echo e($record["unit"]); ?></td>

                            <td>
                                <?php
                                $timestamp = strtotime($record["recorded_at"] ?? "");

                                echo $timestamp !== false
                                    ? e(date("d M Y", $timestamp))
                                    : "Date unavailable";
                                ?>
                            </td>

                            <td>

                                <div class="actions">

                                    <a
                                        class="btn btn-edit"
                                        href="manage-market.php?edit=<?php echo (int)$record["id"]; ?>"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        onsubmit="return confirm('Are you sure you want to delete this price record?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?php echo e($_SESSION["csrf_token"]); ?>"
                                        >

                                        <input type="hidden" name="action" value="delete">

                                        <input
                                            type="hidden"
                                            name="price_id"
                                            value="<?php echo (int)$record["id"]; ?>"
                                        >

                                        <button type="submit" class="btn-delete">
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7">
                            No market price records found. Add your first record above.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

</body>
</html>
