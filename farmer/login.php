
<?php
ini_set("session.use_strict_mode", "1");

session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
    "httponly" => true,
    "samesite" => "Lax"
]);

session_start();

require_once __DIR__ . "/../config/database.php";

$error = "";

// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $csrf_token = $_POST["csrf_token"] ?? "";

    // Validate CSRF token
    if (
        !is_string($csrf_token) ||
        !hash_equals($_SESSION["csrf_token"], $csrf_token)
    ) {
        $error = "Invalid request. Please refresh the page and try again.";

    } elseif (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 150 ||
        !is_string($password) ||
        $password === "" ||
        strlen($password) > 1024
    ) {
        $error = "Please enter a valid email and password.";

    } else {

        // Find user using prepared statement
        $stmt = $conn->prepare(
            "SELECT id, full_name, email, password, role
             FROM users
             WHERE email = ?
             LIMIT 1"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $user = $result->fetch_assoc();

            // Verify password
            if (password_verify($password, $user["password"])) {

                // Regenerate session ID
                session_regenerate_id(true);

                // Store user information
                $_SESSION["user_id"] = $user["id"];
                $_SESSION["full_name"] = $user["full_name"];
                $_SESSION["email"] = $user["email"];
                $_SESSION["role"] = $user["role"];

                // Generate a new CSRF token
                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                $stmt->close();

                // Redirect based on role
                if ($user["role"] === "admin") {
                    header("Location: ../admin/dashboard.php");
                } else {
                    header("Location: dashboard.php");
                }

                exit;
            }
        }

        $stmt->close();

        $error = "Incorrect email or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Farmer Login | Agrofarmer Ethiopia</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .login-container {
            max-width: 450px;
            margin: 70px auto;
            padding: 35px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 25px rgba(0, 0, 0, 0.08);
        }

        .login-container h1 {
            text-align: center;
            color: #245b35;
        }

        .login-container p {
            text-align: center;
            margin-bottom: 25px;
        }

        .login-container label {
            display: block;
            margin: 15px 0 7px;
            font-weight: 600;
        }

        .login-container input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 7px;
            font-size: 15px;
            box-sizing: border-box;
        }

        .login-container button {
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

        .login-container button:hover {
            background: #194528;
        }

        .error {
            background: #ffe5e5;
            color: #a00000;
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 6px;
        }

        @media (max-width: 500px) {
            .login-container {
                margin: 30px 15px;
                padding: 25px 20px;
            }
        }
    </style>
</head>

<body>

    <div class="login-container">

        <h1>Farmer Login</h1>

        <p>Welcome back to Agrofarmer Ethiopia.</p>

        <?php if ($error): ?>
            <div class="error">
                <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"
            >

            <label for="email">Email Address</label>

            <input
                type="email"
                id="email"
                name="email"
                maxlength="150"
                placeholder="Enter your email"
                required
            >

            <label for="password">Password</label>

            <input
                type="password"
                id="password"
                name="password"
                placeholder="Enter your password"
                required
            >

            <button type="submit">Login</button>

        </form>

        <p style="margin-top: 20px;">
            Don't have an account?
            <a href="register.php">Register here</a>
        </p>

        <p>
            <a href="../index.php">Back to Homepage</a>
        </p>

    </div>

</body>
</html>
