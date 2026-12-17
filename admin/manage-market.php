
<?php
session_start();

if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "admin"
) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

$error = "";
$success = "";

// CSRF protection
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// ADD, UPDATE OR DELETE MARKET PRICE
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $error = "Invalid request. Please refresh the page.";
    } else {

        $action = $_POST["action"] ?? "";

        // ADD OR UPDATE PRICE
        if ($action === "save") {

            $id = (int)($_POST["price_id"] ?? 0);
            $cropName = trim($_POST["crop_name"] ?? "");
            $location = trim($_POST["market_location"] ?? "");
            $priceInput = trim($_POST["price"] ?? "");
            $unit = trim($_POST["unit"] ?? "kg");

            $allowedUnits = ["kg", "quintal", "ton", "liter", "piece"];

            if ($cropName === "" || $location === "" || $priceInput === "") {
                $error = "Please complete all required fields.";
            } elseif (!is_numeric($priceInput) || (float)$priceInput < 0) {
                $error = "Please enter a valid non-negative price.";
            } elseif (!in_array($unit, $allowedUnits, true)) {
                $error = "Please select a valid unit.";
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

                    $stmt->bind_param(
                        "ssdsi",
                        $cropName,
                        $location,
                        $price,
                        $unit,
                        $id
                    );

                    if ($stmt->execute()) {
                        $success = "Market price updated successfully!";
                    } else {
                        $error = "Could not update market price.";
                    }

                } else {

                    $stmt = $conn->prepare(
                        "INSERT INTO market_prices
                         (crop_name, market_location, price, unit)
                         VALUES (?, ?, ?, ?)"
                    );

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
                }

                $stmt->close();
            }
        }

        // DELETE PRICE
        elseif ($action === "delete") {

            $id = (int)($_POST["price_id"] ?? 0);

            if ($id > 0) {

                $stmt = $conn->prepare(
                    "DELETE FROM market_prices WHERE id = ?"
                );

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
                $error = "Invalid market price selected.";
            }
        }
    }
}

// LOAD RECORD FOR EDITING
$editPrice = null;

if (isset($_GET["edit"])) {

    $editId = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT * FROM market_prices WHERE id = ?"
    );

    $stmt->bind_param("i", $editId);
    $stmt->execute();

    $editPrice = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// GET ALL MARKET PRICES
$pricesResult = $conn->query(
    "SELECT * FROM market_prices ORDER BY recorded_at DESC, id DESC"
);

$totalPrices = $pricesResult->num_rows;

// GET STATISTICS
$statistics = $conn->query(
    "SELECT COUNT(*) AS total,
            COUNT(DISTINCT crop_name) AS crops,
            COUNT(DISTINCT market_location) AS markets
     FROM market_prices"
)->fetch_assoc();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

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
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="message error">
            <?php echo htmlspecialchars($error); ?>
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
                value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>"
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
                        value="<?php echo htmlspecialchars($editPrice["crop_name"] ?? ""); ?>"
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
                        value="<?php echo htmlspecialchars($editPrice["market_location"] ?? ""); ?>"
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
                        step="0.01"
                        placeholder="Example: 150.00"
                        value="<?php echo htmlspecialchars((string)($editPrice["price"] ?? "")); ?>"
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
                                value="<?php echo $value; ?>"
                                <?php echo $selectedUnit === $value ? "selected" : ""; ?>
                            >
                                <?php echo htmlspecialchars($label); ?>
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

                            <a href="manage-market.php"
                               class="btn btn-cancel">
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

                    <?php while ($record = $pricesResult->fetch_assoc()): ?>

                        <tr>

                            <td><?php echo (int)$record["id"]; ?></td>

                            <td>
                                <strong>
                                    <?php echo htmlspecialchars($record["crop_name"]); ?>
                                </strong>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($record["market_location"] ?? ""); ?>
                            </td>

                            <td class="price-value">
                                ETB <?php echo number_format((float)$record["price"], 2); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($record["unit"]); ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    date("d M Y", strtotime($record["recorded_at"]))
                                );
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
                                            value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="delete"
                                        >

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

                    <?php endwhile; ?>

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
