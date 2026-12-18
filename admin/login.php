
<?php

// SESSION SECURITY
ini_set("session.use_strict_mode", "1");

$isHttps = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";

session_set_cookie_params([
    "httponly" => true,
    "secure" => $isHttps,
    "samesite" => "Lax",
    "path" => "/"
]);

session_start();

require_once __DIR__ . "/../config/database.php";

$error = "";

// Redirect an already authenticated administrator.
if (
    isset($_SESSION["user_id"]) &&
    ($_SESSION["role"] ?? "") === "admin"
) {
    header("Location: dashboard.php");
    exit;
}

// CSRF TOKEN
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// LOGIN PROCESS
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submittedToken = $_POST["csrf_token"] ?? "";

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION["csrf_token"], $submittedToken)
    ) {

        $error = "Invalid request. Please refresh the page and try again.";

    } else {

        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";

        if (
            !is_string($email) ||
            !is_string($password) ||
            $email === "" ||
            $password === ""
        ) {

            $error = "Please enter your email and password.";

        } elseif (
            strlen($email) > 150 ||
            strlen($password) > 1024 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {

            $error = "Invalid administrator email or password.";

        } else {

            $stmt = $conn->prepare(
                "SELECT id, full_name, email, password
                 FROM users
                 WHERE email = ? AND role = 'admin'
                 LIMIT 1"
            );

            if ($stmt) {

                $stmt->bind_param("s", $email);

                if ($stmt->execute()) {

                    $result = $stmt->get_result();

                    if ($result && $result->num_rows === 1) {

                        $admin = $result->fetch_assoc();

                        if (password_verify($password, $admin["password"])) {

                            // Prevent session fixation.
                            session_regenerate_id(true);

                            $_SESSION["user_id"] = (int)$admin["id"];
                            $_SESSION["full_name"] = $admin["full_name"];
                            $_SESSION["email"] = $admin["email"];
                            $_SESSION["role"] = "admin";

                            // Rotate CSRF token after login.
                            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                            $result->free();
                            $stmt->close();

                            header("Location: dashboard.php");
                            exit;
                        }
                    }

                    if ($result) {
                        $result->free();
                    }

                    $error = "Invalid administrator email or password.";

                } else {

                    $error = "Login could not be completed. Please try again.";

                }

                $stmt->close();

            } else {

                $error = "Login could not be completed. Please try again.";

            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="Administrator login for AgroFarmer Ethiopia.">

    <title>Admin Login | AgroFarmer Ethiopia</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f3f7f1;
            font-family: Arial, sans-serif;
        }

        .login-card {
            width: 90%;
            max-width: 430px;
            background: white;
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 8px 30px rgba(0,0,0,.08);
        }

        .login-card h1 {
            color: #174d2b;
            text-align: center;
            margin-bottom: 10px;
        }

        .login-card p {
            text-align: center;
            color: #666;
        }

        .login-card label {
            display: block;
            margin: 18px 0 7px;
            font-weight: bold;
        }

        .login-card input {
            width: 100%;
            padding: 13px;
            box-sizing: border-box;
            border: 1px solid #ccc;
            border-radius: 7px;
        }

        .login-card button {
            width: 100%;
            margin-top: 22px;
            padding: 14px;
            border: none;
            border-radius: 7px;
            background: #237a3b;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .login-card button:hover {
            background: #174d2b;
        }

        .error {
            background: #ffe8e8;
            color: #b42318;
            padding: 12px;
            border-radius: 7px;
            margin-top: 15px;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #237a3b;
            text-decoration: none;
        }

    </style>

</head>

<body>

<div class="login-card">

    <h1>Agrofarmer Admin</h1>

    <p>Sign in to manage the platform.</p>

    <?php if ($error !== ""): ?>

        <div class="error">
            <?php echo htmlspecialchars($error, ENT_QUOTES, "UTF-8"); ?>
        </div>

    <?php endif; ?>

    <form method="POST" action="">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8"); ?>"
        >

        <label for="email">Administrator Email</label>

        <input
            type="email"
            id="email"
            name="email"
            placeholder="admin@agrofarmer.local"
            maxlength="150"
            autocomplete="username"
            required
        >

        <label for="password">Password</label>

        <input
            type="password"
            id="password"
            name="password"
            placeholder="Enter administrator password"
            autocomplete="current-password"
            required
        >

        <button type="submit">
            Login to Admin Dashboard
        </button>

    </form>

    <a class="back-link" href="../index.php">
        ← Back to Homepage
    </a>

</div>

</body>
</html>

<?php
$conn->close();
?>
