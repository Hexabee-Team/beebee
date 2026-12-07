<?php
require_once __DIR__ . "/includes/cookies.php";

$choice = $_POST["consent"] ?? "";
$return = $_POST["return"] ?? "index.php";

// povoľ iba lokálnu adresu
if (!is_string($return) || $return === "" || $return[0] !== "/" || str_starts_with($return, "//")) {
    $return = "index.php";
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && in_array($choice, ["all", "necessary"], true)) {
    set_app_cookie(CONSENT_COOKIE, $choice, 180);

    if ($choice === "necessary") {
        delete_app_cookie(LANG_COOKIE);
    } elseif (!empty($_SESSION["language"])) {
        set_app_cookie(LANG_COOKIE, $_SESSION["language"], 365, false);
    }
}

header("Location: " . $return);
exit;
