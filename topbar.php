
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* prepínač jazyka */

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

/* údaje o používateľovi */

$topbarUser = [
    "name" => $_SESSION["user_name"] ?? "Name",
    "avatar_url" => $_SESSION["user_avatar"] ?? ""
];

$topbarName = trim($topbarUser["name"]);

if ($topbarName === "") {
    $topbarName = "User";
}

/* iniciály používateľa */

$nameParts = preg_split('/\s+/', $topbarName);

$topbarInitials = strtoupper(
    mb_substr($nameParts[0] ?? "U", 0, 1)
);

if (count($nameParts) > 1) {
    $topbarInitials .= strtoupper(
        mb_substr($nameParts[count($nameParts) - 1], 0, 1)
    );
}

/* profilový obrázok */

$topbarAvatar = $topbarUser["avatar_url"];

/* vyhľadávanie */

$topbarPlaceholder = $topbarSearchPlaceholder ?? t("search");

/* notifikácie */

$unreadNotifications = (int) ($_SESSION["unread_notifications"] ?? 0);

/* trieda hornej lišty */

$topbarClass = $topbarClass ?? "projects-topbar";

?>

<header
    id="topbar"
    class="<?= htmlspecialchars($topbarClass, ENT_QUOTES, 'UTF-8') ?>"
>

    <!-- vyhľadávanie -->

    <form
        class="topbar-search"
        id="topbarSearch"
        role="search"
        action="search.php"
        method="GET"
    >

        <span class="search-symbol" aria-hidden="true"></span>

        <input
            type="search"
            name="searchbar"
            placeholder="<?= htmlspecialchars($topbarPlaceholder, ENT_QUOTES, 'UTF-8') ?>"
            aria-label="<?= htmlspecialchars(t("search"), ENT_QUOTES, 'UTF-8') ?>"
        >

    </form>


    <!-- akcie používateľa -->

    <section id="topbarActions" aria-label="User actions">

        <!-- prepínač jazyka -->

        <nav class="language-switcher" aria-label="Select language">

            <a
                href="<?= htmlspecialchars($englishUrl, ENT_QUOTES, 'UTF-8') ?>"
                class="<?= $currentLanguage === 'en' ? 'active' : '' ?>"
                <?= $currentLanguage === 'en' ? 'aria-current="true"' : '' ?>
            >
                EN
            </a>

            <span aria-hidden="true">|</span>

            <a
                href="<?= htmlspecialchars($slovakUrl, ENT_QUOTES, 'UTF-8') ?>"
                class="<?= $currentLanguage === 'sk' ? 'active' : '' ?>"
                <?= $currentLanguage === 'sk' ? 'aria-current="true"' : '' ?>
            >
                SK
            </a>

        </nav>


        <!-- notifikácie -->

        <button
            id="notificationbutton"
            type="button"
            aria-label="<?= htmlspecialchars(t("notifications"), ENT_QUOTES, 'UTF-8') ?>"
        >

            <svg viewBox="0 0 24 24" aria-hidden="true">

                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path>

                <path d="M10 21h4"></path>

            </svg>

            <?php if ($unreadNotifications > 0): ?>

                <span id="notificationdot"></span>

            <?php endif; ?>

        </button>


        <!-- profil používateľa a menu -->

        <section id="profilemenuwrap">

        <button
            id="profilebutton"
            type="button"
            aria-label="User profile"
            aria-haspopup="menu"
            aria-expanded="false"
            aria-controls="profilemenu"
        >

            <span id="profileavatar">

                <?php if (!empty($topbarAvatar)): ?>

                    <img
                        src="<?= htmlspecialchars($topbarAvatar, ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars($topbarName, ENT_QUOTES, 'UTF-8') ?>"
                        onerror="this.style.display='none'; this.parentElement.textContent='<?= htmlspecialchars($topbarInitials, ENT_QUOTES, 'UTF-8') ?>';"
                    >

                <?php else: ?>

                    <?= htmlspecialchars($topbarInitials, ENT_QUOTES, 'UTF-8') ?>

                <?php endif; ?>

            </span>


            <span id="profilename">
                <?= htmlspecialchars($topbarName, ENT_QUOTES, 'UTF-8') ?>
            </span>


            <svg id="chevron" viewBox="0 0 24 24" aria-hidden="true">

                <path d="m7 10 5 5 5-5"></path>

            </svg>

        </button>



            <section id="profilemenu" role="menu" hidden>

                <header class="profilemenu-head">
                    <strong><?= htmlspecialchars($topbarName, ENT_QUOTES, 'UTF-8') ?></strong>
                    <small><?= htmlspecialchars((string) ($_SESSION["user_email"] ?? ""), ENT_QUOTES, 'UTF-8') ?></small>
                </header>

                <a href="profile.php" role="menuitem" class="profilemenu-item">
                    <?= htmlspecialchars(t("profile_settings"), ENT_QUOTES, 'UTF-8') ?>
                </a>

                <form method="POST" action="logout.php" class="logout-form">
                    <?= csrf_field() ?>
                    <button type="submit" role="menuitem" class="profilemenu-item profilemenu-logout">
                        <?= htmlspecialchars(t("logout"), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                </form>

            </section>

        </section>

    </section>

</header>
