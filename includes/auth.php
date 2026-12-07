<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/helpers.php";

if (!isset($_SESSION["user_id"])) {
    require_once __DIR__ . "/database.php";
    require_once __DIR__ . "/cookies.php";

    if (!remember_me_login($pdo)) {
        header("Location: login.php");
        exit;
    }
}
