<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

/* lang switch */

if (isset($_GET["lang"]) && in_array($_GET["lang"], ["en", "sk"], true)) {
    $_SESSION["language"] = $_GET["lang"];
}

$currentLanguage = $_SESSION["language"] ?? "en";
$languageQuery = $_GET;
unset($languageQuery["lang"]);
$englishUrl = $_SERVER["PHP_SELF"] . "?" . http_build_query(
    array_merge($languageQuery, ["lang" => "en"])
);

$slovakUrl = $_SERVER["PHP_SELF"] . "?" . http_build_query(
    array_merge($languageQuery, ["lang" => "sk"])
);

/* user info */

$topbarUser = [
    "name" => $_SESSION["user_name"] ?? "Name",
    "avatar_url" => $_SESSION["user_avatar"] ?? ""
];

$topbarName = trim($topbarUser["name"]);

if ($topbarName === "") {
    $topbarName = "User";
}

/* user initials */

$nameParts = preg_split('/\s+/', $topbarName);

$topbarInitials = strtoupper(
    mb_substr($nameParts[0] ?? "U", 0, 1)
);

if (count($nameParts) > 1) {
    $topbarInitials .= strtoupper(
        mb_substr($nameParts[count($nameParts) - 1], 0, 1)
    );
}

/* avatar */

$topbarAvatar = $topbarUser["avatar_url"];

/* search */

$topbarPlaceholder = $topbarSearchPlaceholder ?? t("search");

/* notifications */

$unreadNotifications = (int) ($_SESSION["unread_notifications"] ?? 0);

/* topbar class */

$topbarClass = $topbarClass ?? "projects-topbar";?>

<header
    id="topbar"
    class="<?= htmlspecialchars($topbarClass, ENT_QUOTES, 'UTF-8') ?>">

    <!-- search -->

    <form
        class="topbar-search"
        id="topbarSearch"
        role="search"
        action="search.php"
        method="GET">

        <span class="search-symbol" aria-hidden="true"></span>

        <input
            type="search"
            name="searchbar"
            placeholder="<?= htmlspecialchars($topbarPlaceholder, ENT_QUOTES, 'UTF-8') ?>"
            aria-label="<?= htmlspecialchars(t("search"), ENT_QUOTES, 'UTF-8') ?>">

    </form>


    <!-- user actions -->

    <section id="topbarActions" aria-label="User actions">

        <!-- language switcher -->

        <nav class="language-switcher" aria-label="Select language">
        <a href="<?= htmlspecialchars($englishUrl, ENT_QUOTES, 'UTF-8') ?>"
                class="<?= $currentLanguage === 'en' ? 'active' : '' ?>"
                <?= $currentLanguage === 'en' ? 'aria-current="true"' : '' ?>>EN</a>
            <span aria-hidden="true">|</span>
            <a href="<?= htmlspecialchars($slovakUrl, ENT_QUOTES, 'UTF-8') ?>"
                class="<?= $currentLanguage === 'sk' ? 'active' : '' ?>"
                <?= $currentLanguage === 'sk' ? 'aria-current="true"' : '' ?>>SK</a></nav>


        <!-- notifications -->

        <button
            id="notificationbutton"
            type="button"
            aria-label="<?= htmlspecialchars(t("notifications"), ENT_QUOTES, 'UTF-8') ?>">

            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path>
                <path d="M10 21h4"></path>

            </svg>

            <?php if ($unreadNotifications > 0): ?>
                <span id="notificationdot"></span>
            <?php endif; ?>

        </button>


        <!-- user profile -->

        <button
            id="profilebutton"
            type="button"
            aria-label="User profile">

            <span id="profileavatar">

                <?php if (!empty($topbarAvatar)): ?>
                    <img
                        src="<?= htmlspecialchars($topbarAvatar, ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars($topbarName, ENT_QUOTES, 'UTF-8') ?>"
                        onerror="this.style.display='none'; this.parentElement.textContent
                        ='<?= htmlspecialchars($topbarInitials, ENT_QUOTES, 'UTF-8') ?>';">

                <?php else: ?>

                    <?= htmlspecialchars($topbarInitials, ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
            </span>


            <span id="profilename"><?= htmlspecialchars($topbarName, ENT_QUOTES, 'UTF-8') ?></span>

            <svg id="chevron" viewBox="0 0 24 24" aria-hidden="true">
                <path d="m7 10 5 5 5-5"></path>
            </svg>
        </button>
    </section>

      <!-- profile menu -->
    <section id="profilemenu" role="menu" hidden>

    <header class="profilemenu-head">
        <strong><?= htmlspecialchars($topbarName, ENT_QUOTES, 'UTF-8') ?></strong>
        <small><?= htmlspecialchars((string) ($_SESSION["user_email"] ?? ""), ENT_QUOTES, 'UTF-8') ?></small>
    </header>

   <nav class="profilemenu-links">
    <a href="profile.php" role="menuitem" class="profilemenu-item">
        <?= t("my_profile") ?>
    </a>

    <a href="account_settings.php" role="menuitem" class="profilemenu-item">
        <?= t("account_settings") ?>
    </a>

    <a href="privacy_security.php" role="menuitem" class="profilemenu-item">
        <?= t("privacy_security") ?>
    </a>

    <a href="help.php" role="menuitem" class="profilemenu-item">
        <?= t("help_support") ?>
    </a>
</nav>

<form method="POST" action="logout.php" class="logout-form">
    <input
        type="hidden"
        name="csrf_token"
        value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>">

    <button type="submit" role="menuitem" class="profilemenu-item profilemenu-logout">
        <?= t("logout") ?>
    </button>
</form>

</section>
</header>
