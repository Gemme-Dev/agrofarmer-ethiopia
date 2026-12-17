
<?php
session_start();
require_once __DIR__ . "/../config/database.php";

$errors = [];
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $full_name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    if ($full_name === "") {
        $errors[] = "Full name is required.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    if (strlen($password) < 8) {
        $errors[] = "Password must contain at least 8 characters.";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    if (empty($errors)) {
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $errors[] = "This email is already registered.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "INSERT INTO users (full_name, email, phone, password, role)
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
                $success = "Registration successful! You can now log in.";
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
    <title>Farmer Registration | Agrofarmer Ethiopia</title>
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
    <p>Join Agrofarmer Ethiopia today.</p>

    <?php foreach ($errors as $error): ?>
        <div class="message error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endforeach; ?>

    <?php if ($success): ?>
        <div class="message success">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <label>Full Name</label>
        <input type="text" name="full_name"
               value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>"
               required>

        <label>Email Address</label>
        <input type="email" name="email"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
               required>

        <label>Phone Number</label>
        <input type="tel" name="phone"
               value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">

        <label>Password</label>
        <input type="password" name="password"
               minlength="8" required>

        <label>Confirm Password</label>
        <input type="password" name="confirm_password"
               minlength="8" required>

        <button type="submit">Create Account</button>
    </form>

    <p style="margin-top:20px;">
        Already have an account?
        <a href="login.php">Login here</a>
    </p>

    <p><a href="../index.php">Back to Homepage</a></p>
</div>

</body>
</html>
