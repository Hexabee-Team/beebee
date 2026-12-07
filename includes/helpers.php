<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists("e")) {
    function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
    }
}

if (!function_exists("csrf_field")) {
    function csrf_field(): string
    {
        if (empty($_SESSION["csrf_token"])) {
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        }
        return '<input type="hidden" name="csrf_token" value="' . e($_SESSION["csrf_token"]) . '">';
    }
}

if (!function_exists("csrf_verify")) {
    function csrf_verify(): void
    {
        $sent  = (string) ($_POST["csrf_token"] ?? "");
        $saved = (string) ($_SESSION["csrf_token"] ?? "");
        if ($saved === "" || $sent === "" || !hash_equals($saved, $sent)) {
            http_response_code(403);
            exit("Invalid request. Please try again.");
        }
    }
}

if (!function_exists("redirect")) {
    function redirect(string $url): void
    {
        header("Location: " . $url);
        exit;
    }
}

if (!function_exists("render_flash")) {
    function render_flash(): void
    {
        if (!isset($_SESSION["flash"])) {
            return;
        }
        $message = $_SESSION["flash"];
        unset($_SESSION["flash"]);

        if (is_array($message)) {
            $text = (string) ($message["message"] ?? "");
            $type = ($message["type"] ?? "success") === "error" ? "error" : "success";
        } else {
            $text = (string) $message;
            $type = "success";
        }

        if ($text !== "") {
            echo '<p class="flash-message flash-' . e($type) . '" role="status">' . e($text) . '</p>';
        }
    }
}
