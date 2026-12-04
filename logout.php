<?php
require_once __DIR__ . "/includes/auth.php";
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    redirect("index.php");
}

csrf_verify();
$language = $_SESSION["language"] ?? "en";
$_SESSION = [];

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


session_destroy();
session_start();
session_regenerate_id(true);

$_SESSION["language"] = $language;
redirect("login.php");
