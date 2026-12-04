
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Escape HTML output
if (!function_exists("e")) {
    function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
    }
}

// Generate CSRF token field
if (!function_exists("csrf_field")) {
    function csrf_field(): string
    {
        if (empty($_SESSION["csrf_token"])) {
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        }

        return '<input type="hidden" name="csrf_token" value="' .
            e($_SESSION["csrf_token"]) . '">';
    }
}

// Verify CSRF token
if (!function_exists("csrf_verify")) {
    function csrf_verify(): void
    {
        $submittedToken = (string) ($_POST["csrf_token"] ?? "");
        $sessionToken = (string) ($_SESSION["csrf_token"] ?? "");

        if (
            $sessionToken === "" ||
            $submittedToken === "" ||
            !hash_equals($sessionToken, $submittedToken)
        ) {
            http_response_code(403);
            exit("Invalid request. Please try again.");
        }
    }
}

// Redirect
if (!function_exists("redirect")) {
    function redirect(string $url): void
    {
        header("Location: " . $url);
        exit;
    }
}

// Display flash message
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
            $type = ($message["type"] ?? "success") === "error"
                ? "error"
                : "success";
        } else {
            $text = (string) $message;
            $type = "success";
        }

        if ($text !== "") {
            echo '<p class="flash-message flash-' . e($type) .
                '" role="status">' . e($text) . '</p>';
        }
    }
}

// Check authentication
if (!isset($_SESSION["user_id"])) {
    redirect("login.php");
}
