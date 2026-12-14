<?php
session_start();
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/languages.php";
require_once __DIR__ . "/includes/database.php";

$userId = (int) $_SESSION["user_id"];

$teamsStmt = $pdo->prepare("
    SELECT
        t.id,
        t.name,
        t.icon_url,
        COUNT(tm_all.user_id) AS member_count
    FROM teams t
    INNER JOIN team_members tm_user ON tm_user.team_id = t.id
    LEFT JOIN team_members tm_all ON tm_all.team_id = t.id
    WHERE tm_user.user_id = :user_id
    GROUP BY t.id, t.name, t.icon_url
    ORDER BY t.created_at DESC
");
$teamsStmt->execute([
    "user_id" => $userId
]);
$teams = $teamsStmt->fetchAll(PDO::FETCH_ASSOC);
$teamCount = count($teams);
$tasksStmt = $pdo->prepare("
    SELECT COUNT(DISTINCT t.id)
    FROM tasks t
    INNER JOIN team_members tm ON tm.team_id = t.team_id
    WHERE tm.user_id = :user_id
");
$tasksStmt->execute([
    "user_id" => $userId
]);
$taskCount = (int) $tasksStmt->fetchColumn();
date_default_timezone_set("Europe/Bratislava");

/* calendar events shared with calendar.php */
if (!isset($_SESSION["calendar_events"])) {
    $_SESSION["calendar_events"] = [];
}

/* topbar */
$topbarSearchPlaceholder = t("search_teams_projects_tasks");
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

$projectsStmt = $pdo->prepare("
    SELECT
        p.id,
        p.name,
        COALESCE(p.description, '') AS description,
        p.status,
        p.cover_url,
        COUNT(t.id) AS total_tasks,
        COALESCE(
            SUM(CASE WHEN t.status = 'done' THEN 1 ELSE 0 END),
            0
        ) AS completed_tasks,
        CASE
            WHEN COUNT(t.id) = 0 THEN 0
            ELSE ROUND(
                100 * SUM(CASE WHEN t.status = 'done' THEN 1 ELSE 0 END)
                / COUNT(t.id)
            )
        END AS progress
    FROM projects p
    INNER JOIN team_members tm ON tm.team_id = p.team_id
    LEFT JOIN tasks t ON t.project_id = p.id
    WHERE tm.user_id = :user_id
    GROUP BY
        p.id,
        p.name,
        p.description,
        p.status,
        p.cover_url,
        p.created_at
    ORDER BY p.created_at DESC
");

$projectsStmt->execute([
    "user_id" => $userId
]);

$projects = $projectsStmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($projects as &$project) {
    $project["theme"] = "portfolio";
}
unset($project);

/* calendar info */
$today = date("Y-m-d");
$currentMonth = (int) date("n");
$currentYear = (int) date("Y");

$firstDay = mktime(0, 0, 0, $currentMonth, 1, $currentYear);
$monthName = date("F Y", $firstDay);

$startDay = (int) date("N", $firstDay);
$calendarStart = strtotime("-" . ($startDay - 1) . " days", $firstDay);

/* dates displayed in mini calendar */
$calendarStartDate = date("Y-m-d", $calendarStart);
$calendarEndDate = date("Y-m-d", strtotime("+41 days", $calendarStart));

/* load dates for mini calendar */
$calendarDatesStmt = $pdo->prepare("
    SELECT event_date
    FROM (
        SELECT d.deadline_date AS event_date
        FROM deadlines d
        INNER JOIN projects p ON p.id = d.project_id
        INNER JOIN team_members tm ON tm.team_id = p.team_id
        WHERE tm.user_id = :deadline_user
          AND d.status = 'pending'

        UNION ALL

        SELECT t.due_date AS event_date
        FROM tasks t
        INNER JOIN team_members tm ON tm.team_id = t.team_id
        WHERE tm.user_id = :task_user
          AND t.due_date IS NOT NULL
          AND t.status <> 'done'

        UNION ALL

        SELECT DATE(e.starts_at) AS event_date
        FROM events e
        INNER JOIN team_members tm ON tm.team_id = e.team_id
        WHERE tm.user_id = :event_user
    ) AS calendar_dates
    WHERE event_date BETWEEN :calendar_start AND :calendar_end
");

$calendarDatesStmt->execute([
    "deadline_user" => $userId,
    "task_user" => $userId,
    "event_user" => $userId,
    "calendar_start" => $calendarStartDate,
    "calendar_end" => $calendarEndDate
]);

$calendarEventDates = [];

foreach ($calendarDatesStmt->fetchAll(PDO::FETCH_COLUMN) as $eventDate) {
    $calendarEventDates[$eventDate] = true;
}

/* include custom calendar events */
foreach ($_SESSION["calendar_events"] as $event) {
    if (!empty($event["date"])) {
        $calendarEventDates[$event["date"]] = true;
    }
}

/* Upcoming deadlines and events */
$upcomingStmt = $pdo->prepare("
    SELECT *
    FROM (
        SELECT
            d.title,
            d.deadline_date AS event_date,
            p.name AS project_name,
            'Project deadline' AS event_type
        FROM deadlines d
        INNER JOIN projects p ON p.id = d.project_id
        INNER JOIN team_members tm ON tm.team_id = p.team_id
        WHERE tm.user_id = :deadline_user
          AND d.deadline_date >= :deadline_today
          AND d.status = 'pending'

        UNION ALL

        SELECT
            t.title,
            t.due_date AS event_date,
            p.name AS project_name,
            'Task due date' AS event_type
        FROM tasks t
        INNER JOIN team_members tm ON tm.team_id = t.team_id
        LEFT JOIN projects p ON p.id = t.project_id
        WHERE tm.user_id = :task_user
          AND t.due_date IS NOT NULL
          AND t.due_date >= :task_today
          AND t.status <> 'done'

        UNION ALL

        SELECT
            e.title,
            DATE(e.starts_at) AS event_date,
            p.name AS project_name,
            'Event' AS event_type
        FROM events e
        INNER JOIN team_members tm ON tm.team_id = e.team_id
        LEFT JOIN projects p ON p.id = e.project_id
        WHERE tm.user_id = :event_user
          AND DATE(e.starts_at) >= :event_today
    ) AS upcoming
    ORDER BY event_date ASC
    LIMIT 6
");

$upcomingStmt->execute([
    "deadline_user" => $userId,
    "deadline_today" => $today,
    "task_user" => $userId,
    "task_today" => $today,
    "event_user" => $userId,
    "event_today" => $today
]);

$upcomingEvents = $upcomingStmt->fetchAll(PDO::FETCH_ASSOC);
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
    <link rel="stylesheet" href="assets/css/copyright.css">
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
                <span><?= t("my_teams") ?></span>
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
                    <?= htmlspecialchars(t($greetingKey), ENT_QUOTES, "UTF-8") ?>,
                    <?= htmlspecialchars($_SESSION["user_name"] ?? "User", ENT_QUOTES, "UTF-8") ?>!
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
                        <span><strong><?= $teamCount ?></strong></span>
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
                        <span><strong><?= $taskCount ?></strong></span>
                        <span><?= t("tasks") ?></span>
                        <small>Total tasks</small>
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
                <header class="dashboard-section-heading dashboard-panel-heading">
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
                <a href="calendar.php" aria-label="Open calendar"></a>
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
                                $outsideMonth = (int) date("n", $currentDate) !== $currentMonth;
                                $isToday = $date === $today;
                                $hasEvent = isset($calendarEventDates[$date]);
                                ?>
                                <td class="<?= $outsideMonth ? 'other-month' : '' ?> <?= $isToday ? 'today' : '' ?>">
                                    <a href="calendar.php?month=<?= date('n', $currentDate) ?>&year=<?= date('Y', $currentDate) ?>">
                                        <?= $dayNumber ?>
                                        <?php if ($hasEvent): ?>
                                            <span
                                                class="calendar-day-dot"
                                                aria-label="Has event"
                                                style="display:inline-block;width:5px;height:5px;border-radius:50%;background:#f6d979;margin-left:3px;vertical-align:middle;">
                                            </span>
                                        <?php endif; ?>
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
                            <?= date("M j, Y", strtotime($event["event_date"])) ?>
                        </small>
                        <small>
                            <?= htmlspecialchars($event["event_type"], ENT_QUOTES, "UTF-8") ?>
                        </small>
                        <?php if (!empty($event["project_name"])): ?>
                            <small>
                                <?= htmlspecialchars($event["project_name"], ENT_QUOTES, "UTF-8") ?>
                            </small>
                        <?php endif; ?>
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
            <?php foreach ($teams as $team): ?>
                <div class="NewsTeamsBox">
                    <div class="hexagonmini">
                        <img
                            src="<?= htmlspecialchars($team["icon_url"] ?: "buttons/members.png", ENT_QUOTES, "UTF-8") ?>"
                            alt=""
                        >
                    </div>
                    <div class="NewsTeamsBoxText">
                        <h5><?= htmlspecialchars($team["name"], ENT_QUOTES, "UTF-8") ?></h5>
                        <small><?= (int) $team["member_count"] ?> <?= t("members") ?></small>
                    </div>
                    <a href="teams.php" aria-label="Open team">→</a>
                </div>
            <?php endforeach; ?>
        </section>
    </aside>
<?php include __DIR__ . "/includes/cookie_banner.php"; 
include __DIR__ . "/copyright.php"; ?>
</body>
</html>
