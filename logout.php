<?php

/* Odhlásenie. Funguje len cez POST s CSRF tokenom (tlačidlo v topbare). */

require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

csrf_verify();

$language = $_SESSION['language'] ?? null;

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

/* jazyk si pamätáme aj po odhlásení */
session_start();
session_regenerate_id(true);

if ($language !== null) {
    $_SESSION['language'] = $language;
}

redirect('login.php');
