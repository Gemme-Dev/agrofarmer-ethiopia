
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

$uploadDir = __DIR__ . "/../uploads/";

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Safely remove an uploaded image
function removeCropImage($filename, $uploadDir) {
    if (!empty($filename)) {
        $safeName = basename($filename);
        $path = $uploadDir . $safeName;

        if (is_file($path)) {
            unlink($path);
        }
    }
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $error = "Invalid request. Please refresh the page.";
    } else {

        $action = $_POST["action"] ?? "";

        // ADD OR UPDATE CROP
        if ($action === "save") {

            $id = (int)($_POST["crop_id"] ?? 0);
            $cropName = trim($_POST["crop_name"] ?? "");
            $description = trim($_POST["description"] ?? "");
            $plantingSeason = trim($_POST["planting_season"] ?? "");
            $harvestSeason = trim($_POST["harvest_season"] ?? "");

            if ($cropName === "") {
                $error = "Please enter the crop name.";
            } else {

                $newImage = null;

                // Process optional image upload
                if (
                    isset($_FILES["image"]) &&
                    $_FILES["image"]["error"] !== UPLOAD_ERR_NO_FILE
                ) {
                    $file = $_FILES["image"];

                    if ($file["error"] !== UPLOAD_ERR_OK) {
                        $error = "Image upload failed.";
                    } elseif ($file["size"] > 3 * 1024 * 1024) {
                        $error = "Image must be smaller than 3 MB.";
                    } else {
                        $finfo = new finfo(FILEINFO_MIME_TYPE);
                        $mime = $finfo->file($file["tmp_name"]);

                        $allowedTypes = [
                            "image/jpeg" => "jpg",
                            "image/png" => "png",
                            "image/webp" => "webp"
                        ];

                        if (!isset($allowedTypes[$mime])) {
                            $error = "Only JPG, PNG and WEBP images are allowed.";
                        } else {
                            $newImage = bin2hex(random_bytes(16))
                                . "." . $allowedTypes[$mime];

                            if (!move_uploaded_file(
                                $file["tmp_name"],
                                $uploadDir . $newImage
                            )) {
                                $error = "Could not save the uploaded image.";
                                $newImage = null;
                            }
                        }
                    }
                }

                if ($error === "") {

                    if ($id > 0) {

                        // Find existing crop image
                        $oldImage = "";

                        $check = $conn->prepare(
                            "SELECT image FROM crops WHERE id = ?"
                        );
                        $check->bind_param("i", $id);
                        $check->execute();

                        $oldCrop = $check->get_result()->fetch_assoc();
                        $check->close();

                        if (!$oldCrop) {
                            $error = "Crop not found.";
                        } else {
                            $oldImage = $oldCrop["image"] ?? "";

                            if ($newImage !== null) {
                                $stmt = $conn->prepare(
                                    "UPDATE crops
                                     SET crop_name = ?,
                                         description = ?,
                                         planting_season = ?,
                                         harvest_season = ?,
                                         image = ?
                                     WHERE id = ?"
                                );

                                $stmt->bind_param(
                                    "sssssi",
                                    $cropName,
                                    $description,
                                    $plantingSeason,
                                    $harvestSeason,
                                    $newImage,
                                    $id
                                );
                            } else {
                                $stmt = $conn->prepare(
                                    "UPDATE crops
                                     SET crop_name = ?,
                                         description = ?,
                                         planting_season = ?,
                                         harvest_season = ?
                                     WHERE id = ?"
                                );

                                $stmt->bind_param(
                                    "ssssi",
                                    $cropName,
                                    $description,
                                    $plantingSeason,
                                    $harvestSeason,
                                    $id
                                );
                            }

                            if ($stmt->execute()) {
                                if ($newImage !== null) {
                                    removeCropImage($oldImage, $uploadDir);
                                }

                                $success = "Crop updated successfully!";
                            } else {
                                if ($newImage !== null) {
                                    removeCropImage($newImage, $uploadDir);
                                }

                                $error = "Could not update crop.";
                            }

                            $stmt->close();
                        }

                    } else {

                        $imageValue = $newImage ?? "";

                        $stmt = $conn->prepare(
                            "INSERT INTO crops
                             (crop_name, description, planting_season,
                              harvest_season, image)
                             VALUES (?, ?, ?, ?, ?)"
                        );

                        $stmt->bind_param(
                            "sssss",
                            $cropName,
                            $description,
                            $plantingSeason,
                            $harvestSeason,
                            $imageValue
                        );

                        if ($stmt->execute()) {
                            $success = "New crop added successfully!";
                        } else {
                            if ($newImage !== null) {
                                removeCropImage($newImage, $uploadDir);
                            }

                            $error = "Could not add crop.";
                        }

                        $stmt->close();
                    }
                }
            }
        }

        // DELETE CROP
        elseif ($action === "delete") {

            $id = (int)($_POST["crop_id"] ?? 0);

            if ($id > 0) {

                $stmt = $conn->prepare(
                    "SELECT image FROM crops WHERE id = ?"
                );
                $stmt->bind_param("i", $id);
                $stmt->execute();

                $crop = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($crop) {

                    $delete = $conn->prepare(
                        "DELETE FROM crops WHERE id = ?"
                    );
                    $delete->bind_param("i", $id);

                    if ($delete->execute()) {
                        removeCropImage($crop["image"], $uploadDir);
                        $success = "Crop deleted successfully!";
                    } else {
                        $error = "Could not delete crop.";
                    }

                    $delete->close();

                } else {
                    $error = "Crop not found.";
                }

            } else {
                $error = "Invalid crop selected.";
            }
        }
    }
}

// Load crop for editing
$editCrop = null;

if (isset($_GET["edit"])) {
    $editId = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT * FROM crops WHERE id = ?"
    );
    $stmt->bind_param("i", $editId);
    $stmt->execute();

    $editCrop = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Load all crops
$cropsResult = $conn->query(
    "SELECT * FROM crops ORDER BY id DESC"
);

$totalCrops = $cropsResult->num_rows;

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Crops | Agrofarmer Ethiopia</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f3f7f1;
            font-family: Arial, sans-serif;
            color: #26352a;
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

        .heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .heading h1 {
            color: #174d2b;
        }

        .stat {
            background: white;
            padding: 18px 25px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,.05);
        }

        .panel {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-top: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,.05);
        }

        .panel h2 {
            color: #174d2b;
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

        .form-group.full {
            grid-column: 1 / -1;
        }

        input, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccd5ce;
            border-radius: 7px;
            font-size: 15px;
        }

        textarea {
            min-height: 110px;
            resize: vertical;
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
            border-collapse: collapse;
            min-width: 750px;
        }

        th, td {
            text-align: left;
            padding: 13px;
            border-bottom: 1px solid #e5e9e5;
            vertical-align: middle;
        }

        th {
            background: #edf4ed;
            color: #174d2b;
        }

        .crop-image {
            width: 75px;
            height: 60px;
            object-fit: cover;
            border-radius: 6px;
        }

        .no-image {
            color: #777;
            font-size: 13px;
        }

        @media(max-width: 650px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full {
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
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main class="container">

    <div class="heading">
        <div>
            <h1>Crop Management</h1>
            <p>Add and manage agricultural crop information.</p>
        </div>

        <div class="stat">
            <strong>Total Crops: <?php echo $totalCrops; ?></strong>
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

    <section class="panel">

        <h2>
            <?php echo $editCrop ? "Edit Crop" : "Add New Crop"; ?>
        </h2>

        <form method="POST" enctype="multipart/form-data">

            <input type="hidden" name="csrf_token"
                   value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

            <input type="hidden" name="action" value="save">

            <input type="hidden" name="crop_id"
                   value="<?php echo (int)($editCrop["id"] ?? 0); ?>">

            <div class="form-grid">

                <div class="form-group">
                    <label for="crop_name">Crop Name *</label>

                    <input
                        type="text"
                        id="crop_name"
                        name="crop_name"
                        placeholder="Example: Coffee"
                        value="<?php echo htmlspecialchars($editCrop["crop_name"] ?? ""); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="planting_season">Planting Season</label>

                    <input
                        type="text"
                        id="planting_season"
                        name="planting_season"
                        placeholder="Example: June - August"
                        value="<?php echo htmlspecialchars($editCrop["planting_season"] ?? ""); ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="harvest_season">Harvest Season</label>

                    <input
                        type="text"
                        id="harvest_season"
                        name="harvest_season"
                        placeholder="Example: October - December"
                        value="<?php echo htmlspecialchars($editCrop["harvest_season"] ?? ""); ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="image">Crop Image (JPG, PNG, WEBP)</label>

                    <input
                        type="file"
                        id="image"
                        name="image"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    >

                    <small>Maximum image size: 3 MB.</small>

                    <?php if (!empty($editCrop["image"])): ?>
                        <p>Current image:</p>
                        <img
                            class="crop-image"
                            src="../uploads/<?php echo rawurlencode(basename($editCrop["image"])); ?>"
                            alt="Current crop image"
                        >
                    <?php endif; ?>
                </div>

                <div class="form-group full">
                    <label for="description">Crop Description</label>

                    <textarea
                        id="description"
                        name="description"
                        placeholder="Enter crop information..."
                    ><?php echo htmlspecialchars($editCrop["description"] ?? ""); ?></textarea>
                </div>

                <div class="form-group full">
                    <div class="actions">

                        <button type="submit" class="btn-primary">
                            <?php echo $editCrop ? "Update Crop" : "Add Crop"; ?>
                        </button>

                        <?php if ($editCrop): ?>
                            <a href="manage-crops.php" class="btn btn-cancel">
                                Cancel Editing
                            </a>
                        <?php endif; ?>

                    </div>
                </div>

            </div>
        </form>

    </section>

    <section class="panel">

        <h2>All Registered Crops</h2>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Crop Name</th>
                        <th>Planting Season</th>
                        <th>Harvest Season</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($totalCrops > 0): ?>

                    <?php while ($crop = $cropsResult->fetch_assoc()): ?>

                        <tr>
                            <td><?php echo (int)$crop["id"]; ?></td>

                            <td>
                                <?php if (!empty($crop["image"])): ?>

                                    <img
                                        class="crop-image"
                                        src="../uploads/<?php echo rawurlencode(basename($crop["image"])); ?>"
                                        alt="<?php echo htmlspecialchars($crop["crop_name"]); ?>"
                                    >

                                <?php else: ?>
                                    <span class="no-image">No image</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <strong>
                                    <?php echo htmlspecialchars($crop["crop_name"]); ?>
                                </strong>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($crop["planting_season"] ?? ""); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($crop["harvest_season"] ?? ""); ?>
                            </td>

                            <td>
                                <div class="actions">

                                    <a
                                        class="btn btn-edit"
                                        href="manage-crops.php?edit=<?php echo (int)$crop["id"]; ?>"
                                    >
                                        Edit
                                    </a>

                                    <form method="POST"
                                          onsubmit="return confirm('Are you sure you want to delete this crop?');">

                                        <input type="hidden" name="csrf_token"
                                               value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

                                        <input type="hidden" name="action" value="delete">

                                        <input type="hidden" name="crop_id"
                                               value="<?php echo (int)$crop["id"]; ?>">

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
                        <td colspan="6">
                            No crops found. Add your first crop using the form above.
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
