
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

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$uploadDir = __DIR__ . "/../uploads/";

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

function removeGuideImage($filename, $uploadDir) {
    if (!empty($filename)) {
        $path = $uploadDir . basename($filename);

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

        // ADD OR UPDATE GUIDE
        if ($action === "save") {

            $id = (int)($_POST["guide_id"] ?? 0);
            $title = trim($_POST["title"] ?? "");
            $category = trim($_POST["category"] ?? "");
            $content = trim($_POST["content"] ?? "");

            if ($title === "" || $content === "") {
                $error = "Guide title and content are required.";
            } else {

                $newImage = null;

                // Process image upload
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
                                $error = "Could not save the image.";
                                $newImage = null;
                            }
                        }
                    }
                }

                if ($error === "") {

                    if ($id > 0) {

                        // Get previous image
                        $check = $conn->prepare(
                            "SELECT image FROM farming_guides WHERE id = ?"
                        );

                        $check->bind_param("i", $id);
                        $check->execute();

                        $oldGuide = $check->get_result()->fetch_assoc();
                        $check->close();

                        if (!$oldGuide) {
                            $error = "Farming guide not found.";
                        } else {

                            $oldImage = $oldGuide["image"] ?? "";

                            if ($newImage !== null) {

                                $stmt = $conn->prepare(
                                    "UPDATE farming_guides
                                     SET title = ?,
                                         category = ?,
                                         content = ?,
                                         image = ?
                                     WHERE id = ?"
                                );

                                $stmt->bind_param(
                                    "ssssi",
                                    $title,
                                    $category,
                                    $content,
                                    $newImage,
                                    $id
                                );

                            } else {

                                $stmt = $conn->prepare(
                                    "UPDATE farming_guides
                                     SET title = ?,
                                         category = ?,
                                         content = ?
                                     WHERE id = ?"
                                );

                                $stmt->bind_param(
                                    "sssi",
                                    $title,
                                    $category,
                                    $content,
                                    $id
                                );
                            }

                            if ($stmt->execute()) {

                                if ($newImage !== null) {
                                    removeGuideImage($oldImage, $uploadDir);
                                }

                                $success = "Farming guide updated successfully!";

                            } else {

                                if ($newImage !== null) {
                                    removeGuideImage($newImage, $uploadDir);
                                }

                                $error = "Could not update farming guide.";
                            }

                            $stmt->close();
                        }

                    } else {

                        $imageValue = $newImage ?? "";

                        $stmt = $conn->prepare(
                            "INSERT INTO farming_guides
                             (title, category, content, image)
                             VALUES (?, ?, ?, ?)"
                        );

                        $stmt->bind_param(
                            "ssss",
                            $title,
                            $category,
                            $content,
                            $imageValue
                        );

                        if ($stmt->execute()) {
                            $success = "Farming guide added successfully!";
                        } else {

                            if ($newImage !== null) {
                                removeGuideImage($newImage, $uploadDir);
                            }

                            $error = "Could not add farming guide.";
                        }

                        $stmt->close();
                    }
                }
            }
        }

        // DELETE GUIDE
        elseif ($action === "delete") {

            $id = (int)($_POST["guide_id"] ?? 0);

            if ($id > 0) {

                $stmt = $conn->prepare(
                    "SELECT image FROM farming_guides WHERE id = ?"
                );

                $stmt->bind_param("i", $id);
                $stmt->execute();

                $guide = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($guide) {

                    $delete = $conn->prepare(
                        "DELETE FROM farming_guides WHERE id = ?"
                    );

                    $delete->bind_param("i", $id);

                    if ($delete->execute()) {
                        removeGuideImage($guide["image"], $uploadDir);
                        $success = "Farming guide deleted successfully!";
                    } else {
                        $error = "Could not delete farming guide.";
                    }

                    $delete->close();

                } else {
                    $error = "Farming guide not found.";
                }

            } else {
                $error = "Invalid farming guide selected.";
            }
        }
    }
}

// Load guide for editing
$editGuide = null;

if (isset($_GET["edit"])) {

    $editId = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT * FROM farming_guides WHERE id = ?"
    );

    $stmt->bind_param("i", $editId);
    $stmt->execute();

    $editGuide = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Get all guides
$guidesResult = $conn->query(
    "SELECT * FROM farming_guides ORDER BY id DESC"
);

$totalGuides = $guidesResult->num_rows;

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manage Farming Guides | Agrofarmer Ethiopia</title>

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

        .heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        h1, h2 {
            color: #174d2b;
        }

        .stat, .panel {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,.05);
        }

        .panel {
            margin-top: 25px;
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

        input, textarea, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccd5ce;
            border-radius: 7px;
            font-size: 15px;
        }

        textarea {
            min-height: 160px;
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
            min-width: 850px;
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

        .guide-image {
            width: 75px;
            height: 60px;
            object-fit: cover;
            border-radius: 6px;
        }

        .actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        @media(max-width: 650px) {
            .form-grid {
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
        <a href="logout.php">Logout</a>
    </nav>

</header>

<main class="container">

    <div class="heading">

        <div>
            <h1>Farming Guide Management</h1>
            <p>Create and manage agricultural learning resources.</p>
        </div>

        <div class="stat">
            <strong>Total Guides: <?php echo $totalGuides; ?></strong>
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
            <?php echo $editGuide ? "Edit Farming Guide" : "Add New Farming Guide"; ?>
        </h2>

        <form method="POST" enctype="multipart/form-data">

            <input type="hidden"
                   name="csrf_token"
                   value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

            <input type="hidden" name="action" value="save">

            <input type="hidden"
                   name="guide_id"
                   value="<?php echo (int)($editGuide["id"] ?? 0); ?>">

            <div class="form-grid">

                <div class="form-group">
                    <label for="title">Guide Title *</label>

                    <input
                        type="text"
                        id="title"
                        name="title"
                        placeholder="Example: Coffee Farming Guide"
                        value="<?php echo htmlspecialchars($editGuide["title"] ?? ""); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="category">Category</label>

                    <select id="category" name="category">

                        <option value="">Select category</option>

                        <?php
                        $categories = [
                            "Crop Production",
                            "Soil Management",
                            "Irrigation",
                            "Pest Control",
                            "Organic Farming",
                            "Livestock",
                            "Harvesting",
                            "General Agriculture"
                        ];

                        foreach ($categories as $category):
                        ?>

                            <option
                                value="<?php echo htmlspecialchars($category); ?>"
                                <?php echo (($editGuide["category"] ?? "") === $category) ? "selected" : ""; ?>
                            >
                                <?php echo htmlspecialchars($category); ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group full">
                    <label for="content">Guide Content *</label>

                    <textarea
                        id="content"
                        name="content"
                        placeholder="Write detailed farming instructions..."
                        required
                    ><?php echo htmlspecialchars($editGuide["content"] ?? ""); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="image">Guide Image (Optional)</label>

                    <input
                        type="file"
                        id="image"
                        name="image"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    >

                    <small>Maximum image size: 3 MB.</small>

                    <?php if (!empty($editGuide["image"])): ?>

                        <p>Current image:</p>

                        <img
                            class="guide-image"
                            src="../uploads/<?php echo rawurlencode(basename($editGuide["image"])); ?>"
                            alt="Current guide image"
                        >

                    <?php endif; ?>

                </div>

                <div class="form-group full">

                    <div class="actions">

                        <button type="submit" class="btn-primary">
                            <?php echo $editGuide ? "Update Guide" : "Add Guide"; ?>
                        </button>

                        <?php if ($editGuide): ?>

                            <a href="manage-guides.php"
                               class="btn btn-cancel">
                                Cancel Editing
                            </a>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        </form>

    </section>

    <section class="panel">

        <h2>All Farming Guides</h2>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Guide Title</th>
                        <th>Category</th>
                        <th>Content Preview</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($totalGuides > 0): ?>

                    <?php while ($guide = $guidesResult->fetch_assoc()): ?>

                        <tr>

                            <td><?php echo (int)$guide["id"]; ?></td>

                            <td>

                                <?php if (!empty($guide["image"])): ?>

                                    <img
                                        class="guide-image"
                                        src="../uploads/<?php echo rawurlencode(basename($guide["image"])); ?>"
                                        alt="Guide image"
                                    >

                                <?php else: ?>

                                    No image

                                <?php endif; ?>

                            </td>

                            <td>
                                <strong>
                                    <?php echo htmlspecialchars($guide["title"]); ?>
                                </strong>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($guide["category"] ?? ""); ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    substr($guide["content"], 0, 90)
                                );
                                ?>...
                            </td>

                            <td>

                                <div class="actions">

                                    <a
                                        class="btn btn-edit"
                                        href="manage-guides.php?edit=<?php echo (int)$guide["id"]; ?>"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        onsubmit="return confirm('Are you sure you want to delete this guide?');"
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
                                            name="guide_id"
                                            value="<?php echo (int)$guide["id"]; ?>"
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
                        <td colspan="6">
                            No farming guides found. Add your first guide above.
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
