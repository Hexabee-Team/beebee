<?php

/*
 * Spoločné časti nových stránok (hlavička dokumentu a bočné menu).
 * Použitie:
 *     require_once __DIR__ . "/includes/auth.php";
 *     require_once __DIR__ . "/includes/languages.php";
 *     require_once __DIR__ . "/includes/layout.php";
 *     $user = require_login();
 *     render_head("Teams", ["pages.css"]);
 *     render_sidebar("teams");
 */

/** Adresa súboru s časom poslednej zmeny, aby prehliadač nepoužil starú kópiu z pamäte. */
function asset(string $path): string
{
    $file = __DIR__ . '/../' . $path;
    $version = is_file($file) ? filemtime($file) : 0;

    return e($path) . '?v=' . $version;
}

function render_head(string $title, array $extraCss = [], array $extraJs = []): void
{
    global $currentLanguage;

    echo '<!DOCTYPE html>' . "\n";
    echo '<html lang="' . e($currentLanguage) . '">' . "\n<head>\n";
    echo '    <meta charset="UTF-8">' . "\n";
    echo '    <meta name="viewport" content="width=device-width, initial-scale=1.0">' . "\n";
    echo '    <title>' . e($title) . ' | HEXABEE</title>' . "\n";
    echo '    <link rel="stylesheet" href="' . asset('assets/css/style.css') . '">' . "\n";
    echo '    <link rel="stylesheet" href="' . asset('assets/css/topbar.css') . '">' . "\n";

    foreach ($extraCss as $css) {
        echo '    <link rel="stylesheet" href="' . asset('assets/css/' . $css) . '">' . "\n";
    }

    echo '    <script src="' . asset('assets/js/script.js') . '" defer></script>' . "\n";
    echo '    <script src="' . asset('assets/js/topbar.js') . '" defer></script>' . "\n";

    foreach ($extraJs as $js) {
        echo '    <script src="' . asset('assets/js/' . $js) . '" defer></script>' . "\n";
    }

    echo "</head>\n<body>\n";
}

function render_sidebar(string $active): void
{
    $items = [
        'dashboard' => ['index.php',    'home_buttons.png', 'dashboard'],
        'teams'     => ['teams.php',    'members.png',      'my_teams'],
        'projects'  => ['projects.php', 'projects.png',     'projects'],
        'tasks'     => ['tasks.php',    'tasks.png',        'tasks'],
        'calendar'  => ['calendar.php', 'calendar.png',     'calendar'],
        'files'     => ['files.php',    'files.png',        'files'],
        'members'   => ['members.php',  'add_members.png',  'members'],
    ];
    ?>
    <aside id="sidebar">

        <a href="index.php" id="sidebarlogo">
            <img src="assets/logo.png" id="iconLogo" alt="HEXABEE logo">
            <span>HEXABEE</span>
        </a>

        <nav id="sidebarNav">
            <?php foreach ($items as $key => [$href, $icon, $label]): ?>
                <a
                    href="<?= e($href) ?>"
                    class="nav-item<?= $key === $active ? ' active' : '' ?>"
                    <?= $key === $active ? 'aria-current="page"' : '' ?>>
                    <img src="buttons/<?= e($icon) ?>" class="nav-icon" alt="">
                    <span><?= e(t($label)) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

    </aside>
    <?php
}

/** Kalendárne farby podľa tímu (databáza farbu udalosti neukladá). */
function team_color(int $teamId): string
{
    $palette = ['#f6d979', '#f4b6a9', '#b9d8f0', '#c5e3b5', '#d9c3ee', '#f0c987'];

    return $palette[$teamId % count($palette)];
}
