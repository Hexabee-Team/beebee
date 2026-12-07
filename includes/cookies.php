<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const REMEMBER_COOKIE = "hexabee_remember";
const REMEMBER_DAYS   = 30;
const LANG_COOKIE     = "hexabee_lang";
const CONSENT_COOKIE  = "hexabee_cookie_consent";

/* nastaví cookie s bezpečnými parametrami */
function set_app_cookie(string $name, string $value, int $days, bool $httpOnly = true): void
{
    setcookie($name, $value, [
        "expires"  => time() + $days * 86400,
        "path"     => "/",
        "secure"   => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
        "httponly" => $httpOnly,
        "samesite" => "Lax",
    ]);
    $_COOKIE[$name] = $value;
}

/* zmaže cookie */
function delete_app_cookie(string $name): void
{
    setcookie($name, "", [
        "expires"  => time() - 3600,
        "path"     => "/",
        "secure"   => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
        "httponly" => true,
        "samesite" => "Lax",
    ]);
    unset($_COOKIE[$name]);
}

/* "all", "necessary" alebo "" (ešte nevybral) */
function cookie_consent(): string
{
    $value = $_COOKIE[CONSENT_COOKIE] ?? "";
    return in_array($value, ["all", "necessary"], true) ? $value : "";
}

/* vytvorí remember-me token (DB + cookie) */
function remember_me_create(PDO $pdo, int $userId): void
{
    $selector  = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));

    $stmt = $pdo->prepare("
        INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at)
        VALUES (:user_id, :selector, :token_hash, :expires_at)
    ");
    $stmt->execute([
        "user_id"    => $userId,
        "selector"   => $selector,
        "token_hash" => hash("sha256", $validator),
        "expires_at" => date("Y-m-d H:i:s", time() + REMEMBER_DAYS * 86400),
    ]);

    set_app_cookie(REMEMBER_COOKIE, $selector . ":" . $validator, REMEMBER_DAYS);
}

/* prihlásenie z cookie */
function remember_me_login(PDO $pdo): bool
{
    if (isset($_SESSION["user_id"])) {
        return true;
    }

    $cookie = $_COOKIE[REMEMBER_COOKIE] ?? "";
    if (strpos($cookie, ":") === false) {
        return false;
    }

    [$selector, $validator] = explode(":", $cookie, 2);

    $stmt = $pdo->prepare("
        SELECT rt.id, rt.user_id, rt.token_hash, u.name, u.email, u.avatar_url
        FROM remember_tokens rt
        INNER JOIN users u ON u.id = rt.user_id
        WHERE rt.selector = :selector
          AND rt.expires_at > :now
    ");
    $stmt->execute([
        "selector" => $selector,
        "now"      => date("Y-m-d H:i:s"),
    ]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row || !hash_equals($row["token_hash"], hash("sha256", $validator))) {
        if ($row) {
            $pdo->prepare("DELETE FROM remember_tokens WHERE id = :id")
                ->execute(["id" => $row["id"]]);
        }
        delete_app_cookie(REMEMBER_COOKIE);
        return false;
    }

    $pdo->prepare("DELETE FROM remember_tokens WHERE id = :id")
        ->execute(["id" => $row["id"]]);

    session_regenerate_id(true);
    $_SESSION["user_id"]     = (int) $row["user_id"];
    $_SESSION["user_name"]   = $row["name"];
    $_SESSION["user_email"]  = $row["email"];
    $_SESSION["user_avatar"] = $row["avatar_url"] ?? "";

    remember_me_create($pdo, (int) $row["user_id"]);
    return true;
}

/* odhlásenie – zmaže token tohto zariadenia */
function remember_me_clear(PDO $pdo): void
{
    $cookie = $_COOKIE[REMEMBER_COOKIE] ?? "";
    if (strpos($cookie, ":") !== false) {
        [$selector] = explode(":", $cookie, 2);
        $pdo->prepare("DELETE FROM remember_tokens WHERE selector = :selector")
            ->execute(["selector" => $selector]);
    }
    delete_app_cookie(REMEMBER_COOKIE);
}

/* zmena hesla – odhlási všetky zariadenia */
function remember_me_clear_all(PDO $pdo, int $userId): void
{
    $pdo->prepare("DELETE FROM remember_tokens WHERE user_id = :user_id")
        ->execute(["user_id" => $userId]);
    delete_app_cookie(REMEMBER_COOKIE);
}
