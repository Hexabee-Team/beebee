<?php

/*
 * Prihlásenie, ochrana stránok a pomocné funkcie.
 *
 * Na začiatku každej chránenej stránky:
 *     require_once __DIR__ . "/includes/auth.php";
 *     $user = require_login();
 */

require_once __DIR__ . '/database.php';

date_default_timezone_set('Europe/Bratislava');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* e-mail môže mať najviac toľko znakov (formuláre aj kontrola v PHP) */
const EMAIL_MAX_LENGTH = 37;

/* escape pre výpis do HTML */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

/**
 * Pustí ďalej len prihláseného používateľa, inak presmeruje na login.php.
 * Vráti riadok používateľa z databázy (id, name, email, avatar_url, role).
 * Pri každom načítaní obnoví meno, avatar a počet neprečítaných notifikácií v session
 * (topbar ich číta odtiaľ).
 */
function require_login(): array
{
    $userId = current_user_id();

    if ($userId !== null) {
        $stmt = db()->prepare(
            'SELECT id, name, email, avatar_url, role FROM users WHERE id = ?'
        );
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if ($user) {
            $_SESSION['user_name']   = $user['name'];
            $_SESSION['user_avatar'] = $user['avatar_url'] ?? '';
            $_SESSION['user_email'] = $user['email'];

            $unread = db()->prepare(
                'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0'
            );
            $unread->execute([$userId]);
            $_SESSION['unread_notifications'] = (int) $unread->fetchColumn();

            return $user;
        }
    }

    /* neprihlásený alebo používateľ už neexistuje */
    unset(
        $_SESSION['user_id'],
        $_SESSION['user_name'],
        $_SESSION['user_avatar'],
        $_SESSION['unread_notifications']
    );

    header('Location: login.php');
    exit;
}

/* CSRF ochrana formulárov, ktoré niečo menia (POST) */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $sent = $_POST['csrf'] ?? '';

    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Invalid request (CSRF token).');
    }
}

/* krátke správy po akcii (zobrazia sa raz) */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function render_flash(): void
{
    foreach ($_SESSION['flash'] ?? [] as $item) {
        echo '<p class="flash flash--' . e($item['type']) . '" role="status">'
            . e($item['message']) . '</p>';
    }

    unset($_SESSION['flash']);
}

/* presmerovanie späť na stránku po POST (vzor Post/Redirect/Get) */

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}
