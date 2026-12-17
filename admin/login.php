
<?php
session_start();

require_once __DIR__ . "/../config/database.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if (empty($email) || empty($password)) {
        $error = "Please enter your email and password.";
    } else {
        $stmt = $conn->prepare(
            "SELECT id, full_name, email, password, role
             FROM users
             WHERE email = ? AND role = 'admin'
             LIMIT 1"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();

            if (password_verify($password, $admin["password"])) {
                session_regenerate_id(true);

                $_SESSION["user_id"] = $admin["id"];
                $_SESSION["full_name"] = $admin["full_name"];
                $_SESSION["email"] = $admin["email"];
                $_SESSION["role"] = "admin";

                header("Location: dashboard.php");
                exit;
            }
        }

        $error = "Invalid administrator email or password.";
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Agrofarmer Ethiopia</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">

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

    <?php if (!empty($error)): ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">

        <label for="email">Administrator Email</label>

        <input
            type="email"
            id="email"
            name="email"
            placeholder="admin@agrofarmer.local"
            required
        >

        <label for="password">Password</label>

        <input
            type="password"
            id="password"
            name="password"
            placeholder="Enter administrator password"
            required
        >

        <button type="submit">Login to Admin Dashboard</button>

    </form>

    <a class="back-link" href="../index.php">
        ← Back to Homepage
    </a>

</div>

</body>
</html>
