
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

// ADMIN AUTHORIZATION
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "admin"
) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

// OUTPUT ESCAPING
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$message = "";
$error = "";

$farmers = [];
$total_farmers = 0;
$databaseError = false;

// CSRF TOKEN
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// DELETE FARMER
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["delete_farmer"])
) {

    $submittedToken = $_POST["csrf_token"] ?? "";

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION["csrf_token"], $submittedToken)
    ) {
        $error = "Invalid request. Please refresh the page and try again.";

    } else {

        // Rotate the token after a valid submission.
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

        $farmerId = filter_var(
            $_POST["farmer_id"] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($farmerId === false || $farmerId === null || $farmerId <= 0) {

            $error = "Invalid farmer account.";

        } else {

            $stmt = $conn->prepare(
                "DELETE FROM users
                 WHERE id = ? AND role = 'farmer'"
            );

            if ($stmt) {

                $stmt->bind_param("i", $farmerId);

                if ($stmt->execute()) {

                    if ($stmt->affected_rows > 0) {
                        $message = "Farmer account deleted successfully.";
                    } else {
                        $error = "Farmer not found or could not be deleted.";
                    }

                } else {
                    $error = "Could not delete the farmer account. Check whether related records prevent deletion.";
                }

                $stmt->close();

            } else {
                $error = "Database error. Could not prepare the deletion.";
            }
        }
    }
}

// SEARCH FARMERS
$search = $_GET["search"] ?? "";

if (!is_string($search)) {
    $search = "";
}

$search = trim($search);

if (strlen($search) > 300) {
    $error = "Search text must not exceed 300 characters.";
    $search = "";
}

if ($search !== "") {

    $stmt = $conn->prepare(
        "SELECT id, full_name, email, phone, created_at
         FROM users
         WHERE role = 'farmer'
         AND (
             full_name LIKE ?
             OR email LIKE ?
             OR phone LIKE ?
         )
         ORDER BY id DESC"
    );

    if ($stmt) {

        $term = "%" . $search . "%";

        $stmt->bind_param("sss", $term, $term, $term);

    } else {
        $databaseError = true;
    }

} else {

    $stmt = $conn->prepare(
        "SELECT id, full_name, email, phone, created_at
         FROM users
         WHERE role = 'farmer'
         ORDER BY id DESC"
    );

    if (!$stmt) {
        $databaseError = true;
    }
}

// EXECUTE SEARCH AND LOAD FARMERS
if ($stmt) {

    if ($stmt->execute()) {

        $result = $stmt->get_result();

        if ($result) {

            while ($farmer = $result->fetch_assoc()) {
                $farmers[] = $farmer;
            }

            $result->free();

            $total_farmers = count($farmers);

        } else {
            $databaseError = true;
        }

    } else {
        $databaseError = true;
    }

    $stmt->close();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="Manage registered farmer accounts in AgroFarmer Ethiopia.">

    <title>Manage Farmers | AgroFarmer Ethiopia</title>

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
            left: 0;
            top: 0;
            width: 245px;
            height: 100vh;
            background: #123d2a;
            padding: 28px 18px;
            color: white;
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
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        h1, h2 {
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

        .admin-label {
            background: white;
            padding: 11px 17px;
            border-radius: 9px;
            font-size: 13px;
            font-weight: 700;
        }

        .stats {
            background: white;
            border-radius: 13px;
            padding: 23px;
            max-width: 280px;
            margin-bottom: 25px;
            border: 1px solid #e5ebe3;
        }

        .stats p {
            color: #7c887e;
            font-size: 13px;
        }

        .stats h2 {
            color: #1c6037;
            font-size: 30px;
            margin-top: 7px;
        }

        .panel {
            background: white;
            border-radius: 13px;
            padding: 24px;
            border: 1px solid #e5ebe3;
        }

        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .panel-header h2 {
            font-size: 20px;
        }

        .search-form {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        input {
            padding: 11px 13px;
            border: 1px solid #dce4dc;
            border-radius: 8px;
            outline: none;
            font-family: inherit;
            min-width: 220px;
        }

        input:focus {
            border-color: #39844f;
        }

        button, .clear-btn {
            border: none;
            border-radius: 8px;
            padding: 11px 16px;
            font-family: inherit;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            font-size: 13px;
        }

        .search-btn {
            background: #1d6339;
            color: white;
        }

        .clear-btn {
            background: #edf2ed;
            color: #385443;
        }

        .success {
            background: #e4f5e8;
            color: #246b37;
            padding: 13px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 14px;
        }

        .error {
            background: #fde9e7;
            color: #a3332c;
            padding: 13px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 14px;
        }

        .database-error {
            background: #fff4df;
            color: #805b16;
            padding: 13px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 14px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th, td {
            padding: 15px 12px;
            text-align: left;
            border-bottom: 1px solid #edf0eb;
            font-size: 13px;
        }

        th {
            color: #738074;
            font-size: 12px;
            text-transform: uppercase;
            background: #f8faf7;
        }

        td {
            color: #405044;
        }

        .farmer-name {
            color: #1c5030;
            font-weight: 700;
        }

        .role-badge {
            background: #e8f5e9;
            color: #28723e;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }

        .delete-btn {
            background: #fff0ee;
            color: #bd3930;
            padding: 8px 12px;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #859087;
        }

        .warning {
            margin-top: 18px;
            color: #94712b;
            background: #fff8e8;
            padding: 12px;
            border-radius: 8px;
            font-size: 12px;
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

            .topbar {
                align-items: flex-start;
            }

            .panel {
                padding: 15px;
            }

            input {
                min-width: 0;
                width: 100%;
            }

            .search-form {
                width: 100%;
            }

            .search-form button,
            .search-form a {
                text-align: center;
            }
        }

    </style>

</head>

<body>

<aside class="sidebar">

    <div class="logo">Agro<span>Farmer.</span></div>

    <a href="dashboard.php" class="nav-link">Dashboard</a>

    <a href="manage-crops.php" class="nav-link">Manage Crops</a>

    <a href="manage-guides.php" class="nav-link">Farming Guides</a>

    <a href="manage-market.php" class="nav-link">Market Prices</a>

    <a href="manage-farmers.php" class="nav-link active">Manage Farmers</a>

    <a href="manage-messages.php" class="nav-link">Contact Messages</a>

    <a href="logout.php" class="nav-link">Logout</a>

</aside>

<main class="main">

    <div class="topbar">

        <div>
            <h1>Manage Farmers</h1>

            <p class="subtitle">
                View, search and manage registered farmer accounts.
            </p>
        </div>

        <div class="admin-label">
            Administrator
        </div>

    </div>

    <?php if ($message): ?>

        <div class="success">
            <?php echo e($message); ?>
        </div>

    <?php endif; ?>

    <?php if ($error): ?>

        <div class="error">
            <?php echo e($error); ?>
        </div>

    <?php endif; ?>

    <?php if ($databaseError): ?>

        <div class="database-error">
            Some farmer information could not be loaded. Please check your database connection.
        </div>

    <?php endif; ?>

    <!-- FARMER STATISTICS -->

    <section class="stats">

        <p>Farmers Found</p>

        <h2><?php echo (int)$total_farmers; ?></h2>

    </section>

    <!-- REGISTERED FARMERS -->

    <section class="panel">

        <div class="panel-header">

            <h2>Registered Farmers</h2>

            <form method="GET" class="search-form">

                <input
                    type="text"
                    name="search"
                    placeholder="Search name, email or phone..."
                    value="<?php echo e($search); ?>"
                    maxlength="300"
                >

                <button type="submit" class="search-btn">
                    Search
                </button>

                <?php if ($search !== ""): ?>

                    <a href="manage-farmers.php" class="clear-btn">
                        Clear
                    </a>

                <?php endif; ?>

            </form>

        </div>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Farmer Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Registration Date</th>
                        <th>Role</th>
                        <th>Action</th>
                    </tr>

                </thead>

                <tbody>

                <?php if ($total_farmers > 0): ?>

                    <?php foreach ($farmers as $farmer): ?>

                        <tr>

                            <td>
                                <?php echo (int)$farmer["id"]; ?>
                            </td>

                            <td class="farmer-name">
                                <?php echo e($farmer["full_name"]); ?>
                            </td>

                            <td>
                                <?php echo e($farmer["email"]); ?>
                            </td>

                            <td>
                                <?php echo e($farmer["phone"] ?? "Not provided"); ?>
                            </td>

                            <td>

                                <?php
                                $timestamp = strtotime($farmer["created_at"] ?? "");

                                echo $timestamp !== false
                                    ? e(date("d M Y", $timestamp))
                                    : "Date unavailable";
                                ?>

                            </td>

                            <td>

                                <span class="role-badge">
                                    Farmer
                                </span>

                            </td>

                            <td>

                                <form
                                    method="POST"
                                    onsubmit="return confirm('Are you sure you want to permanently delete this farmer account?');"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?php echo e($_SESSION["csrf_token"]); ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="farmer_id"
                                        value="<?php echo (int)$farmer["id"]; ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="delete_farmer"
                                        value="1"
                                        class="delete-btn"
                                    >
                                        Delete
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="7" class="empty">
                            No registered farmers found.
                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <div class="warning">
            Warning: Deleting a farmer permanently removes their account.
            The effect on associated farmer profile data depends on your database foreign-key settings.
        </div>

    </section>

</main>

</body>
</html>

<?php
$conn->close();
?>
