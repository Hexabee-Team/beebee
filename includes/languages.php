
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* available lang */

$availableLanguages = ["en", "sk"];

/* change lang */

if (isset($_GET["lang"])) {
    $selectedLanguage = strtolower($_GET["lang"]);

    if (in_array($selectedLanguage, $availableLanguages, true)) {
        $_SESSION["language"] = $selectedLanguage;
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

/* rranslation func */

function t(string $key): string
{
    global $translations;

    return $translations[$key] ?? $key;
}
