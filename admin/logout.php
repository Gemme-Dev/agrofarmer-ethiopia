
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

// Clear all session variables.
$_SESSION = [];

// Delete the session cookie.
if (ini_get("session.use_cookies")) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        [
            "expires" => time() - 42000,
            "path" => $params["path"],
            "domain" => $params["domain"],
            "secure" => $params["secure"],
            "httponly" => $params["httponly"],
            "samesite" => $params["samesite"] ?? "Lax"
        ]
    );
}

// Destroy the current session.
session_destroy();

// Redirect to admin login.
header("Location: login.php");
exit;

?>
