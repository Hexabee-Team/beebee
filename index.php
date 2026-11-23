
<?php

session_start();

require_once __DIR__ . "/includes/languages.php";

date_default_timezone_set("Europe/Bratislava");

/* calendar events shared with calendar.php */

if (!isset($_SESSION["calendar_events"])) {
    $_SESSION["calendar_events"] = [];
}

/* topbar */

$topbarSearchPlaceholder = "Search teams, projects or tasks...";
$topbarClass = "dashboard-topbar";

/* greeting based on current time */

$currentHour = (int) date("G");

if ($currentHour >= 5 && $currentHour < 12) {
    $greetingKey = "good_morning";
} elseif ($currentHour >= 12 && $currentHour < 18) {
    $greetingKey = "good_afternoon";
} else {
    $greetingKey = "good_evening";
}

/* temp data, replace with database info later */

$projects = [
    [
        "id" => 1,
        "name" => "Portfolio",
        "description" => "Personal website",
        "progress" => 40,
        "theme" => "portfolio"
    ],
    [
        "id" => 2,
        "name" => "ORBIT App",
        "description" => "Educational astronomy app",
        "progress" => 70,
        "theme" => "orbit"
    ],
    [
        "id" => 3,
        "name" => "School Project",
        "description" => "Database system",
        "progress" => 30,
        "theme" => "school"
    ]
];

/* calendar info */

$today = date("Y-m-d");
$currentMonth = (int) date("n");
$currentYear = (int) date("Y");

$firstDay = mktime(0, 0, 0, $currentMonth, 1, $currentYear);
$monthName = date("F Y", $firstDay);

$startDay = (int) date("N", $firstDay);
$calendarStart = strtotime("-" . ($startDay - 1) . " days", $firstDay);

/* upcoming events */

$upcomingEvents = [];

foreach ($_SESSION["calendar_events"] as $event) {

    $eventDate = $event["date"] ?? "";

    if ($eventDate >= $today) {
        $upcomingEvents[] = $event;
    }
}

usort($upcomingEvents, function ($a, $b) {
    return strcmp($a["date"] ?? "", $b["date"] ?? "");
});

$upcomingEvents = array_slice($upcomingEvents, 0, 4);

?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLanguage, ENT_QUOTES, "UTF-8") ?>">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | HEXABEE</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/topbar.css">

    <script src="assets/js/script.js" defer></script>

</head>

<body>

    <!-- sidebar -->

    <aside id="sidebar">

        <a href="index.php" id="sidebarlogo">
            <img src="assets/logo.png" id="iconLogo" alt="HEXABEE logo">
            <span>HEXABEE</span>
        </a>

        <nav id="sidebarNav">

            <a href="index.php" class="nav-item active" aria-current="page">
                <img src="buttons/home_buttons.png" class="nav-icon" alt="">
                <span><?= t("dashboard") ?></span>
            </a>

            <a href="teams.php" class="nav-item">
                <img src="buttons/members.png" class="nav-icon" alt="">
                <span><?= t("my_teams") ?></</span>
            </a>

            <a href="projects.php" class="nav-item">
                <img src="buttons/projects.png" class="nav-icon" alt="">
                <span><?= t("projects") ?></span>
            </a>

            <a href="tasks.php" class="nav-item">
                <img src="buttons/tasks.png" class="nav-icon" alt="">
                <span><?= t("tasks") ?></span>
            </a>

            <a href="calendar.php" class="nav-item">
                <img src="buttons/calendar.png" class="nav-icon" alt="">
                <span><?= t("calendar") ?></span>
            </a>

            <a href="files.php" class="nav-item">
                <img src="buttons/files.png" class="nav-icon" alt="">
                <span><?= t("files") ?></span>
            </a>

            <a href="members.php" class="nav-item">
                <img src="buttons/add_members.png" class="nav-icon" alt="">
                <span><?= t("members") ?></span>
            </a>

        </nav>

    </aside>

    <main id="mainContent" class="dashboard-main">

        <?php include __DIR__ . "/topbar.php"; ?>

        <section id="dashboardContent" class="dashboard-content">

            <!-- welcome -->

            <section class="dashboard-welcome">

                <h1 id="MainText">
                    <?= htmlspecialchars(t($greetingKey), ENT_QUOTES, "UTF-8") ?>, Name!
                </h1>

                <p id="SmallMainText">
                    <?= t("welcome_message") ?>
                </p>

            </section>


            <!-- summary cards -->

            <section id="HeadContainer">

                <article class="HeadBox">

                    <div class="hexagon">
                        <img src="buttons/members.png" alt="">
                    </div>

                    <div class="TextBox">
                        <span><strong>3</strong></span>
                        <span><?= t("teams") ?></span>
                        <small><?= t("youre_in") ?></small>
                    </div>

                </article>


                <article class="HeadBox">

                    <div class="hexagon">
                        <img src="buttons/projects.png" alt="">
                    </div>

                    <div class="TextBox">
                        <span><strong><?= count($projects) ?></strong></span>
                        <span><?= t("projects") ?></span>
                        <small><?= t("active") ?></small>
                    </div>

                </article>


                <article class="HeadBox">

                    <div class="hexagon">
                        <img src="buttons/tasks.png" alt="">
                    </div>

                    <div class="TextBox">
                        <span><strong>—</strong></span>
                        <span><?= t("tasks") ?></span>
                        <small><?= t("not_available_yet") ?></small>
                    </div>

                </article>


                <article class="HeadBox">

                    <div class="hexagon">
                        <img src="buttons/calendar.png" alt="">
                    </div>

                    <div class="TextBox">
                        <span><strong><?= count($upcomingEvents) ?></strong></span>
                        <span><?= t("events") ?></span>
                        <small><?= t("upcoming") ?></small>
                    </div>

                </article>

            </section>


            <!-- projects -->

            <section class="dashboard-section">

                <header class="dashboard-section-heading">

                    <h2><?= t("my_projects") ?></h2>

                    <a href="projects.php"><?= t("view_all") ?> →</a>

                </header>


                <section id="NewsContainer">

                    <?php foreach ($projects as $project): ?>

                        <article class="NewsBox">

                            <div class="project-preview project-preview--<?= htmlspecialchars($project["theme"], ENT_QUOTES, "UTF-8") ?>">

                                <img src="buttons/projects.png" alt="Project image placeholder">

                            </div>


                            <section class="project-card-content">

                                <header class="project-card-heading">

                                    <section>

                                        <h3>
                                            <?= htmlspecialchars($project["name"], ENT_QUOTES, "UTF-8") ?>
                                        </h3>

                                        <p>
                                            <?= htmlspecialchars($project["description"], ENT_QUOTES, "UTF-8") ?>
                                        </p>

                                    </section>

                                </header>


                                <div class="project-progress-label">

                                    <span><?= t("progress") ?></span>

                                    <strong>
                                        <?= (int) $project["progress"] ?>%
                                    </strong>

                                </div>


                                <div
                                    class="project-progress-track"
                                    role="progressbar"
                                    aria-label="<?= htmlspecialchars($project["name"], ENT_QUOTES, "UTF-8") ?> progress"
                                    aria-valuemin="0"
                                    aria-valuemax="100"
                                    aria-valuenow="<?= (int) $project["progress"] ?>">

                                    <span style="width: <?= (int) $project["progress"] ?>%"></span>

                                </div>

                            </section>

                        </article>

                    <?php endforeach; ?>

                </section>

            </section>

        </section>

    </main>


    <!-- right panel -->

    <aside id="rightPanel">

        <!-- mini cal -->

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


        <!-- upcoming events -->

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
                        </small>

                    </article>

                <?php endforeach; ?>

            <?php else: ?>

                <p class="no-events">
                    <?= t("nothing_planned") ?>
                </p>

            <?php endif; ?>

        </section>


        <!-- my teams -->

        <section class="rightPanelCard">

            <header class="dashboard-section-heading">

                <h3><?= t("my_teams") ?></h3>

                <a href="teams.php"><?= t("view_all") ?></a>

            </header>


            <div class="NewsTeamsBox">

                <div class="hexagonmini">
                    <img src="buttons/members.png" alt="">
                </div>

                <div class="NewsTeamsBoxText">
                    <h5>Hexabee</h5>
                    <small>4 <?= t("members") ?></small>
                </div>

                <a href="teams.php" aria-label="Open Hexabee team">→</a>

            </div>


            <div class="NewsTeamsBox">

                <div class="hexagonmini">
                    <img src="buttons/members.png" alt="">
                </div>

                <div class="NewsTeamsBoxText">
                    <h5>ORBIT</h5>
                    <small>3 <?= t("members") ?></small>
                </div>

                <a href="teams.php" aria-label="Open ORBIT team">→</a>

            </div>


            <div class="NewsTeamsBox">

                <div class="hexagonmini">
                    <img src="buttons/members.png" alt="">
                </div>

                <div class="NewsTeamsBoxText">
                    <h5>Lumina VR</h5>
                    <small>2 <?= t("members") ?></small>
                </div>

                <a href="teams.php" aria-label="Open Lumina VR team">→</a>

            </div>

        </section>

    </aside>

</body>
</html>
