<?php
require_once __DIR__ . "/cookies.php";
if (cookie_consent() === ""): ?>
<link rel="stylesheet" href="assets/css/cookies.css">
<section id="cookieBanner" role="dialog" aria-label="Cookies">
    <p>
        Hexabee uses necessary cookies for sign-in and "Remember me".
        With your consent we also remember your language.
    </p>
    <form method="POST" action="consent.php">
        <input type="hidden" name="return"
               value="<?= htmlspecialchars($_SERVER["REQUEST_URI"], ENT_QUOTES, "UTF-8") ?>">
        <button type="submit" name="consent" value="necessary" class="cookie-btn-secondary">Only necessary</button>
        <button type="submit" name="consent" value="all" class="cookie-btn-primary">Accept all</button>
    </form>
</section>
<?php endif; ?>
