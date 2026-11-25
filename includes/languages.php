
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* dostupné jazyky */

$availableLanguages = ["en", "sk"];

/* zmena jazyka */

if (isset($_GET["lang"])) {
    $selectedLanguage = strtolower($_GET["lang"]);

    if (in_array($selectedLanguage, $availableLanguages, true)) {
        $_SESSION["language"] = $selectedLanguage;
    }
}

/* predvolený jazyk */

$currentLanguage = $_SESSION["language"] ?? "en";

/* načítanie jazykového súboru */

$languageFile = __DIR__ . "/../languages/" . $currentLanguage . ".php";

if (!file_exists($languageFile)) {
    $currentLanguage = "en";
    $languageFile = __DIR__ . "/../languages/en.php";
}

$translations = require $languageFile;

/* funkcia na preklad textov */

function t(string $key): string
{
    global $translations;

    return $translations[$key] ?? $key;
}
