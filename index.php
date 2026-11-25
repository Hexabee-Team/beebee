
<?php

require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/languages.php";
require_once __DIR__ . "/includes/queries.php";
require_once __DIR__ . "/includes/layout.php";

$user = require_login();
$userId = (int) $user["id"];

/* horná lišta */

$topbarSearchPlaceholder = "Search teams, projects or tasks...";
$topbarClass = "dashboard-topbar";

/* pozdrav podľa aktuálneho času */

$currentHour = (int) date("G");

if ($currentHour >= 5 && $currentHour < 12) {
    $greetingKey = "good_morning";
} elseif ($currentHour >= 12 && $currentHour < 18) {
    $greetingKey = "good_afternoon";
} else {
    $greetingKey = "good_evening";
}

/* údaje z databázy */

$counts = dashboard_counts($userId);

$projects = array_slice(
    array_values(array_filter(
        user_projects($userId),
        fn(array $project): bool => $project["status"] === "ongoing"
    )),
    0,
    3
);

$myTeams = array_slice(user_teams($userId), 0, 3);

$recentActivity = recent_activity($userId, 6);

/* údaje o kalendári */

$today = date("Y-m-d");
$currentMonth = (int) date("n");
$currentYear = (int) date("Y");

$firstDay = mktime(0, 0, 0, $currentMonth, 1, $currentYear);
$monthName = date("F Y", $firstDay);

$startDay = (int) date("N", $firstDay);
$calendarStart = strtotime("-" . ($startDay - 1) . " days", $firstDay);

/* nadchádzajúce udalosti a termíny projektov */

$upcomingAll = upcoming_items($userId, $today, 50);
$upcomingEvents = array_slice($upcomingAll, 0, 4);

?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLanguage, ENT_QUOTES, "UTF-8") ?>">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | HEXABEE</title>

    <link rel="stylesheet" href="<?= asset("assets/css/style.css") ?>">
    <link rel="stylesheet" href="<?= asset("assets/css/topbar.css") ?>">

    <script src="<?= asset("assets/js/script.js") ?>" defer></script>
    <script src="<?= asset("assets/js/topbar.js") ?>" defer></script>

</head>

<body>

    <!-- bočný panel -->

    <aside id="sidebar">

        <a href="index.php" id="sidebarlogo">
            <img src="assets/logo.png" id="iconLogo" alt="HEXABEE logo">
            <span>HEXABEE</span>
        </a>

        <nav id="sidebarNav">

            <a href="index.php" class="nav-item active" aria-current="page">
                <img src="buttons/home_buttons.png" class="nav-icon" alt="">
                <span>Dashboard</span>
            </a>

            <a href="teams.php" class="nav-item">
                <img src="buttons/members.png" class="nav-icon" alt="">
                <span>My Teams</span>
            </a>

            <a href="projects.php" class="nav-item">
                <img src="buttons/projects.png" class="nav-icon" alt="">
                <span>Projects</span>
            </a>

            <a href="tasks.php" class="nav-item">
                <img src="buttons/tasks.png" class="nav-icon" alt="">
                <span>Tasks</span>
            </a>

            <a href="calendar.php" class="nav-item">
                <img src="buttons/calendar.png" class="nav-icon" alt="">
                <span>Calendar</span>
            </a>

            <a href="files.php" class="nav-item">
                <img src="buttons/files.png" class="nav-icon" alt="">
                <span>Files</span>
            </a>

            <a href="members.php" class="nav-item">
                <img src="buttons/add_members.png" class="nav-icon" alt="">
                <span>Members</span>
            </a>

        </nav>

    </aside>

    <main id="mainContent" class="dashboard-main">

        <?php include __DIR__ . "/topbar.php"; ?>

        <section id="dashboardContent" class="dashboard-content">

            <!-- uvítanie -->

            <section class="dashboard-welcome">

                <h1 id="MainText">
                    <?= htmlspecialchars(t($greetingKey), ENT_QUOTES, "UTF-8") ?>, <?= e(explode(" ", trim($user["name"]))[0]) ?>!
                </h1>

                <p id="SmallMainText">
                    <?= t("welcome_message") ?>
                </p>

            </section>


            <!-- súhrnné karty -->

            <section id="HeadContainer">

                <article class="HeadBox">

                    <section class="hexagon">
                        <img src="buttons/members.png" alt="">
                    </section>

                    <section class="TextBox">
                        <span><strong><?= (int) $counts["teams"] ?></strong></span>
                        <span><?= t("teams") ?></span>
                        <small><?= t("youre_in") ?></small>
                    </section>

                </article>


                <article class="HeadBox">

                    <section class="hexagon">
                        <img src="buttons/projects.png" alt="">
                    </section>

                    <section class="TextBox">
                        <span><strong><?= (int) $counts["active_projects"] ?></strong></span>
                        <span><?= t("projects") ?></span>
                        <small><?= t("active") ?></small>
                    </section>

                </article>


                <article class="HeadBox">

                    <section class="hexagon">
                        <img src="buttons/tasks.png" alt="">
                    </section>

                    <section class="TextBox">
                        <span><strong><?= (int) $counts["tasks_in_progress"] ?></strong></span>
                        <span><?= t("tasks") ?></span>
                        <small><?= t("in_progress") ?></small>
                    </section>

                </article>


                <article class="HeadBox">

                    <section class="hexagon">
                        <img src="buttons/calendar.png" alt="">
                    </section>

                    <section class="TextBox">
                        <span><strong><?= count($upcomingAll) ?></strong></span>
                        <span><?= t("events") ?></span>
                        <small><?= t("upcoming") ?></small>
                    </section>

                </article>

            </section>


            <!-- projekty -->

            <section class="dashboard-section">

                <header class="dashboard-section-heading">

                    <h2><?= t("my_projects") ?></h2>

                    <a href="projects.php"><?= t("view_all") ?> →</a>

                </header>


                <section id="NewsContainer">

                    <?php if (count($projects) === 0): ?>
                        <p class="no-events"><?= t("no_projects_yet") ?></p>
                    <?php endif; ?>

                    <?php foreach ($projects as $project): ?>

                        <article class="NewsBox">

                            <section class="project-preview project-preview--<?= htmlspecialchars($project["theme"], ENT_QUOTES, "UTF-8") ?>">

                                <img src="buttons/projects.png" alt="Project image placeholder">

                            </section>


                            <section class="project-card-content">

                                <header class="project-card-heading">

                                    <section>

                                        <h3>
                                            <?= htmlspecialchars($project["name"], ENT_QUOTES, "UTF-8") ?>
                                        </h3>

                                        <p>
                                            <?= htmlspecialchars((string) $project["description"], ENT_QUOTES, "UTF-8") ?>
                                        </p>

                                    </section>

                                </header>


                                <section class="project-progress-label">

                                    <span><?= t("progress") ?></span>

                                    <strong>
                                        <?= (int) $project["progress"] ?>%
                                    </strong>

                                </section>


                                <section
                                    class="project-progress-track"
                                    role="progressbar"
                                    aria-label="<?= htmlspecialchars($project["name"], ENT_QUOTES, "UTF-8") ?> progress"
                                    aria-valuemin="0"
                                    aria-valuemax="100"
                                    aria-valuenow="<?= (int) $project["progress"] ?>">

                                    <span style="width: <?= (int) $project["progress"] ?>%"></span>

                                </section>

                            </section>

                        </article>

                    <?php endforeach; ?>

                </section>

            </section>


            <!-- nedávna aktivita -->

            <section class="dashboard-section">

                <header class="dashboard-section-heading">

                    <h2><?= htmlspecialchars(t("recent_activity"), ENT_QUOTES, "UTF-8") ?></h2>

                </header>

                <?php if (count($recentActivity) === 0): ?>

                    <p class="no-events"><?= htmlspecialchars(t("no_activity"), ENT_QUOTES, "UTF-8") ?></p>

                <?php else: ?>

                    <section class="activity-card">

                        <ul class="activity-feed">

                            <?php foreach ($recentActivity as $entry): ?>

                                <li>
                                    <?= htmlspecialchars($entry["message"], ENT_QUOTES, "UTF-8") ?>
                                    <small>
                                        <?= htmlspecialchars($entry["team_name"], ENT_QUOTES, "UTF-8") ?>
                                        ·
                                        <?= htmlspecialchars($entry["user_name"], ENT_QUOTES, "UTF-8") ?>
                                        ·
                                        <?= htmlspecialchars(date("j. n. Y H:i", strtotime($entry["created_at"])), ENT_QUOTES, "UTF-8") ?>
                                    </small>
                                </li>

                            <?php endforeach; ?>

                        </ul>

                    </section>

                <?php endif; ?>

            </section>

        </section>

    </main>


    <!-- pravý panel -->

    <aside id="rightPanel">

        <!-- mini kalendár -->

        <section class="rightPanelCard">

            <header class="dashboard-section-heading">

                <h2><?= htmlspecialchars($monthName, ENT_QUOTES, "UTF-8") ?></h2>

                <a href="calendar.php" aria-label="Open calendar">↗</a>

            </header>


            <table class="mini-calendar">

                <thead>

                    <tr>
                        <th>M</th>
                        <th>T</th>
                        <th>W</th>
                        <th>T</th>
                        <th>F</th>
                        <th>S</th>
                        <th>S</th>
                    </tr>

                </thead>

                <tbody>

                    <?php for ($week = 0; $week < 6; $week++): ?>

                        <tr>

                            <?php for ($day = 0; $day < 7; $day++): ?>

                                <?php

                                $currentDate = strtotime(
                                    "+" . (($week * 7) + $day) . " days",
                                    $calendarStart
                                );

                                $date = date("Y-m-d", $currentDate);
                                $dayNumber = date("j", $currentDate);

                                $outsideMonth =
                                    (int) date("n", $currentDate) !== $currentMonth;

                                $isToday = $date === $today;

                                ?>

                                <td class="<?= $outsideMonth ? 'other-month' : '' ?> <?= $isToday ? 'today' : '' ?>">

                                    <a href="calendar.php?month=<?= date('n', $currentDate) ?>&year=<?= date('Y', $currentDate) ?>">
                                        <?= $dayNumber ?>
                                    </a>

                                </td>

                            <?php endfor; ?>

                        </tr>

                    <?php endfor; ?>

                </tbody>

            </table>


            <footer class="calendar-panel-footer">

                <a href="calendar.php"><?= t("open_calendar") ?></a>

                <a href="calendar.php" aria-label="Open calendar">→</a>

            </footer>

        </section>


        <!-- nadchádzajúce udalosti -->

        <section class="rightPanelCard">

            <header class="dashboard-section-heading">

                <h3><?= t("upcoming_events") ?></h3>

                <a href="calendar.php"><?= t("view_all") ?></a>

            </header>


            <?php if (count($upcomingEvents) > 0): ?>

                <?php foreach ($upcomingEvents as $event): ?>

                    <article class="upcoming-event">

                        <strong>
                            <?= htmlspecialchars($event["title"] ?? "", ENT_QUOTES, "UTF-8") ?>
                        </strong>

                        <small>
                            <?= date("M j, Y", strtotime($event["date"])) ?>
                            <?= $event["kind"] === "deadline" ? "· " . e(t("deadline")) : "" ?>
                        </small>

                    </article>

                <?php endforeach; ?>

            <?php else: ?>

                <p class="no-events">
                    <?= t("nothing_planned") ?>
                </p>

            <?php endif; ?>

        </section>


        <!-- moje tímy -->

        <section class="rightPanelCard">

            <header class="dashboard-section-heading">

                <h3><?= t("my_teams") ?></h3>

                <a href="teams.php"><?= t("view_all") ?></a>

            </header>


            <?php if (count($myTeams) === 0): ?>
                <p class="no-events"><?= t("no_teams") ?></p>
            <?php endif; ?>

            <?php foreach ($myTeams as $team): ?>

                <section class="NewsTeamsBox">

                    <section class="hexagonmini">
                        <img src="buttons/members.png" alt="">
                    </section>

                    <section class="NewsTeamsBoxText">
                        <h5><?= e($team["name"]) ?></h5>
                        <small><?= (int) $team["members"] ?> <?= t("members") ?></small>
                    </section>

                    <a href="tasks.php?team=<?= (int) $team["id"] ?>"
                       aria-label="<?= e($team["name"]) ?>">→</a>

                </section>

            <?php endforeach; ?>

        </section>

    </aside>

</body>
</html>
