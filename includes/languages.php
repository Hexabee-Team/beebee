<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/cookies.php"; // NOVÉ

/* available lang */

$availableLanguages = ["en", "sk"];

/* change lang */

if (isset($_GET["lang"])) {
    $selectedLanguage = strtolower($_GET["lang"]);

    if (in_array($selectedLanguage, $availableLanguages, true)) {
        $_SESSION["language"] = $selectedLanguage;

        // NOVÉ – ulož jazyk do cookie, ak dal "Accept all"
        if (cookie_consent() === "all") {
            set_app_cookie(LANG_COOKIE, $selectedLanguage, 365, false);
        }
    }
}

/* NOVÉ – jazyk z cookie, ak ešte nie je v session */

if (empty($_SESSION["language"])) {
    $cookieLang = $_COOKIE[LANG_COOKIE] ?? "";

    if (in_array($cookieLang, $availableLanguages, true)) {
        $_SESSION["language"] = $cookieLang;
    }
}

/* default lang */

$currentLanguage = $_SESSION["language"] ?? "en";

/* load lang file */

$languageFile = __DIR__ . "/../languages/" . $currentLanguage . ".php";

if (!file_exists($languageFile)) {
    $currentLanguage = "en";
    $languageFile = __DIR__ . "/../languages/en.php";
}

$translations = require $languageFile;

/* translation func */

function t(string $key): string
{
    global $translations;

    return $translations[$key] ?? $key;
}
