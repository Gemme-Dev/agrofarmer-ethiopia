
<?php
session_start();

require_once __DIR__ . "/../config/database.php";

// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$errors = [];
$success = "";

$full_name = "";
$email = "";
$phone = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Verify CSRF token
    $submitted_token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($submitted_token) ||
        !hash_equals($_SESSION["csrf_token"], $submitted_token)
    ) {
        $errors[] = "Invalid form submission. Please refresh the page and try again.";
    }

    $full_name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");

    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    // Validate full name
    if ($full_name === "" || strlen($full_name) > 150) {
        $errors[] = "Full name is required and must not exceed 150 characters.";
    }

    // Validate email
    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 150
    ) {
        $errors[] = "Please enter a valid email address (maximum 150 characters).";
    }

    // Validate phone
    if (strlen($phone) > 20) {
        $errors[] = "Phone number must not exceed 20 characters.";
    }

    // Validate password
    if (!is_string($password) || strlen($password) < 8) {
        $errors[] = "Password must contain at least 8 characters.";
    }

    if (strlen($password) > 72) {
        $errors[] = "Password must not exceed 72 characters.";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    if (empty($errors)) {

        $check = $conn->prepare(
            "SELECT id FROM users WHERE email = ?"
        );

        $check->bind_param("s", $email);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $errors[] = "This email is already registered.";

        } else {

            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare(
                "INSERT INTO users
                (full_name, email, phone, password, role)
                VALUES (?, ?, ?, ?, 'farmer')"
            );

            $stmt->bind_param(
                "ssss",
                $full_name,
                $email,
                $phone,
                $hashed_password
            );

            if ($stmt->execute()) {

                // Regenerate session ID
                session_regenerate_id(true);

                // Rotate CSRF token
                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                $success = "Registration successful! You can now log in.";

                $full_name = "";
                $email = "";
                $phone = "";

            } else {

                $errors[] = "Registration failed. Please try again.";

            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Farmer Registration | AgroFarmer Ethiopia</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .register-container {
            max-width: 520px;
            margin: 60px auto;
            padding: 35px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
        }

        .register-container h1 {
            text-align: center;
            color: #245b35;
            margin-bottom: 10px;
        }

        .register-container p {
            text-align: center;
            margin-bottom: 25px;
        }

        .register-container label {
            display: block;
            margin: 15px 0 7px;
            font-weight: 600;
        }

        .register-container input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 7px;
            font-size: 15px;
        }

        .register-container button {
            width: 100%;
            padding: 14px;
            margin-top: 22px;
            background: #245b35;
            color: white;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-size: 16px;
        }

        .register-container button:hover {
            background: #174326;
        }

        .message {
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 6px;
        }

        .error {
            background: #ffe5e5;
            color: #a00000;
        }

        .success {
            background: #e4f8e9;
            color: #17632c;
        }
    </style>
</head>

<body>

<div class="register-container">

    <h1>Create Farmer Account</h1>

    <p>Join AgroFarmer Ethiopia today.</p>

    <?php foreach ($errors as $error): ?>
        <div class="message error">
            <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endforeach; ?>

    <?php if ($success): ?>
        <div class="message success">
            <?= htmlspecialchars($success, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"
        >

        <label for="full_name">Full Name</label>

        <input
            type="text"
            id="full_name"
            name="full_name"
            maxlength="150"
            value="<?= htmlspecialchars($full_name, ENT_QUOTES, "UTF-8") ?>"
            required
        >

        <label for="email">Email Address</label>

        <input
            type="email"
            id="email"
            name="email"
            maxlength="150"
            value="<?= htmlspecialchars($email, ENT_QUOTES, "UTF-8") ?>"
            required
        >

        <label for="phone">Phone Number</label>

        <input
            type="tel"
            id="phone"
            name="phone"
            maxlength="20"
            value="<?= htmlspecialchars($phone, ENT_QUOTES, "UTF-8") ?>"
        >

        <label for="password">Password</label>

        <input
            type="password"
            id="password"
            name="password"
            minlength="8"
            maxlength="72"
            required
        >

        <label for="confirm_password">Confirm Password</label>

        <input
            type="password"
            id="confirm_password"
            name="confirm_password"
            minlength="8"
            maxlength="72"
            required
        >

        <button type="submit">Create Account</button>

    </form>

    <p style="margin-top:20px;">
        Already have an account?
        <a href="login.php">Login here</a>
    </p>

    <p>
        <a href="../index.php">Back to Homepage</a>
    </p>

</div>

</body>
</html>
