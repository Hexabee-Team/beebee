<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/languages.php";
require_once __DIR__ . "/includes/database.php";

/* calendar events */

if (!isset($_SESSION["calendar_events"])) {
    $_SESSION["calendar_events"] = [];
}
$userId = (int) $_SESSION["user_id"];

/* load project deadlines */

$deadlinesStmt = $pdo->prepare("
    SELECT
        d.id,
        d.title,
        d.deadline_date AS event_date,
        p.name AS project_name,
        'deadline' AS event_type
    FROM deadlines d
    INNER JOIN projects p
        ON p.id = d.project_id
    INNER JOIN team_members tm
        ON tm.team_id = p.team_id
    WHERE tm.user_id = :user_id
      AND d.status = 'pending'
");

$deadlinesStmt->execute([
    "user_id" => $userId
]);

$projectDeadlines = $deadlinesStmt->fetchAll(PDO::FETCH_ASSOC);


/* load task due dates */

$tasksDueStmt = $pdo->prepare("
    SELECT
        t.id,
        t.title,
        t.due_date AS event_date,
        p.name AS project_name,
        'task' AS event_type
    FROM tasks t
    INNER JOIN team_members tm
        ON tm.team_id = t.team_id
    LEFT JOIN projects p
        ON p.id = t.project_id
    WHERE tm.user_id = :user_id
      AND t.due_date IS NOT NULL
      AND t.status <> 'done'
");

$tasksDueStmt->execute([
    "user_id" => $userId
]);

$taskDeadlines = $tasksDueStmt->fetchAll(PDO::FETCH_ASSOC);


/* combine db items */

$calendarItems = array_merge(
    $projectDeadlines,
    $taskDeadlines
);
/* current month/year */

$month = isset($_GET["month"]) ? (int) $_GET["month"] : (int) date("n");
$year = isset($_GET["year"]) ? (int) $_GET["year"] : (int) date("Y");

if ($month < 1 || $month > 12) {
    $month = (int) date("n");
}

if ($year < 2000 || $year > 2100) {
    $year = (int) date("Y");
}

/* add event */

if (isset($_POST["add_event"])) {

    $title = trim($_POST["title"] ?? "");
    $eventDate = $_POST["event_date"] ?? "";
    $color = $_POST["event_color"] ?? "#f6d979";

    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
        $color = "#f6d979";
    }

    $dateObject = DateTime::createFromFormat("!Y-m-d", $eventDate);

    if (
        $title !== "" &&
        $dateObject !== false &&
        $dateObject->format("Y-m-d") === $eventDate
    ) {
        $_SESSION["calendar_events"][] = [
            "title" => $title,
            "date" => $eventDate,
            "color" => $color
        ];
    }

    header("Location: calendar.php?month=$month&year=$year");
    exit;
}

/* delete event */

if (isset($_POST["delete_event"])) {

    $eventIndex = (int) ($_POST["event_index"] ?? -1);

    if (isset($_SESSION["calendar_events"][$eventIndex])) {

        unset($_SESSION["calendar_events"][$eventIndex]);

        $_SESSION["calendar_events"] = array_values(
            $_SESSION["calendar_events"]
        );
    }

    header("Location: calendar.php?month=$month&year=$year");
    exit;
}

/* month info */

$firstDay = mktime(0, 0, 0, $month, 1, $year);

$monthName = date("F Y", $firstDay);

$previous = strtotime("-1 month", $firstDay);
$next = strtotime("+1 month", $firstDay);

/* calendar starts on monday */

$startDay = (int) date("N", $firstDay);

$calendarStart = strtotime(
    "-" . ($startDay - 1) . " days",
    $firstDay
);

$topbarSearchPlaceholder = t("search_calendar");

?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLanguage, ENT_QUOTES, 'UTF-8') ?>">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= t("calendar") ?> | HEXABEE</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/calendar.css">
    <link rel="stylesheet" href="assets/css/topbar.css">
    <link rel="stylesheet" href="assets/css/copyright.css">

    <script src="assets/js/script.js" defer></script>
    <script src="assets/js/calendar.js" defer></script>

</head>

<body>

    <!-- sidebar -->

    <aside id="sidebar">

        <a href="index.php" id="sidebarlogo">
            <img src="assets/logo.png" id="iconLogo" alt="logo">
            <span>HEXABEE</span>
        </a>

        <nav id="sidebarNav">

            <a href="index.php" class="nav-item">
                <img src="buttons/home_buttons.png" class="nav-icon" alt="dashboard">
                <span><?= t("dashboard") ?></span>
            </a>

            <a href="teams.php" class="nav-item">
                <img src="buttons/members.png" class="nav-icon" alt="teams">
                <span><?= t("my_teams") ?></span>
            </a>

            <a href="projects.php" class="nav-item">
                <img src="buttons/projects.png" class="nav-icon" alt="projects">
                <span><?= t("projects") ?></span>
            </a>

            <a href="tasks.php" class="nav-item">
                <img src="buttons/tasks.png" class="nav-icon" alt="tasks">
                <span><?= t("tasks") ?></span>
            </a>

            <a href="calendar.php" class="nav-item active" aria-current="page">
                <img src="buttons/calendar.png" class="nav-icon" alt="calendar">
                <span><?= t("calendar") ?></span>
            </a>

            <a href="files.php" class="nav-item">
                <img src="buttons/files.png" class="nav-icon" alt="files">
                <span><?= t("files") ?></span>
            </a>

            <a href="members.php" class="nav-item">
                <img src="buttons/add_members.png" class="nav-icon" alt="members">
                <span><?= t("members") ?></span>
            </a>

        </nav>

    </aside>

    <!-- main content -->

    <main id="mainContent">

        <?php include __DIR__ . "/topbar.php"; ?>

        <section class="calendar-page">

            <!-- calendar -->

            <section class="calendar">

                <nav class="calendar-navigation">

                    <a
                        href="?month=<?= date('n', $previous) ?>&year=<?= date('Y', $previous) ?>"
                        aria-label="<?= t("previous_month") ?>">
                        &#8592;
                    </a>

                    <h2><?= htmlspecialchars($monthName, ENT_QUOTES, "UTF-8") ?></h2>

                    <a
                        href="?month=<?= date('n', $next) ?>&year=<?= date('Y', $next) ?>"
                        aria-label="<?= t("next_month") ?>">
                        &#8594;
                    </a>

                </nav>

                <!-- calendar table -->

                <table>

                    <thead>
                        <tr>
                            <th><?= t("mon") ?></th>
                            <th><?= t("tue") ?></th>
                            <th><?= t("wed") ?></th>
                            <th><?= t("thu") ?></th>
                            <th><?= t("fri") ?></th>
                            <th><?= t("sat") ?></th>
                            <th><?= t("sun") ?></th>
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

                                    $outsideMonth = (int) date("n", $currentDate) !== $month;

                                    ?>

                                    <td class="<?= $outsideMonth ? 'other-month' : '' ?>">

                                        <strong><?= $dayNumber ?></strong>

                                        <?php foreach ($_SESSION["calendar_events"] as $eventIndex => $event): ?>

                                            <?php if (($event["date"] ?? "") === $date): ?>

                                                <?php

                                                $eventColor = $event["color"] ?? "#f6d979";
                                                $eventTitle = $event["title"] ?? "";

                                                ?>

                                                <article
                                                    class="calendar-event"
                                                    style="background-color: <?= htmlspecialchars($eventColor, ENT_QUOTES, "UTF-8") ?>;">

                                                    <span>
                                                        <?= nl2br(htmlspecialchars($eventTitle, ENT_QUOTES, "UTF-8")) ?>
                                                    </span>

                                                    <form method="POST">

                                                        <input
                                                            type="hidden"
                                                            name="event_index"
                                                            value="<?= (int) $eventIndex ?>">

                                                        <button
                                                            type="submit"
                                                            name="delete_event"
                                                            class="delete-event"
                                                            title="<?= t("delete_event") ?>"
                                                            aria-label="<?= t("delete_event") ?>">
                                                            &times;
                                                        </button>

                                                    </form>

                                                </article>

                                            <?php endif; ?>

                                        <?php endforeach; ?>
                                        <?php foreach ($calendarItems as $item): ?>

    <?php if ($item["event_date"] === $date): ?>

        <article class="calendar-event calendar-database-event">

            <span>
                <?= htmlspecialchars(
                    $item["title"],
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>
            </span>

            <?php if (!empty($item["project_name"])): ?>
                <small>
                    <?= htmlspecialchars(
                        $item["project_name"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>
                </small>
            <?php endif; ?>

            <small>
                <?= $item["event_type"] === "deadline" ? "Project deadline": "" ?>
            </small>

        </article>

    <?php endif; ?>

<?php endforeach; ?>

                                    </td>

                                <?php endfor; ?>

                            </tr>

                        <?php endfor; ?>

                    </tbody>

                </table>

            </section>

            <!-- add event panel -->

            <aside class="event-sidebar">
                <h2><?= t("add_event") ?></h2>

                <form method="POST" id="eventForm">

                    <label for="eventTitle"><?= t("event_name") ?></label>

                    <textarea
                        id="eventTitle"
                        name="title"
                        placeholder="<?= t("event_name_placeholder") ?>"
                        rows="3"
                        required></textarea>

                    <label><?= t("date") ?></label>

                    <!-- custom date picker -->

                    <section class="date-picker">

                        <button
                            type="button"
                            class="date-picker-button"
                            id="datePickerButton">

                            <span id="selectedDate"><?= t("select_date") ?></span>

                            <span class="date-picker-icon">
                                <img src="buttons/calendar.png" alt="Calendar">
                            </span>

                        </button>

                        <input
                            type="hidden"
                            name="event_date"
                            id="eventDate"
                            required>

                        <section class="date-picker-popup" id="datePickerPopup">

                            <header class="date-picker-header">

                                <button type="button" id="previousMonth">
                                    &#8592;
                                </button>

                                <h3 id="datePickerMonth"></h3>

                                <button type="button" id="nextMonth">
                                    &#8594;
                                </button>

                            </header>

                            <section class="date-picker-weekdays">

                                <span><?= t("mon") ?></span>
                                <span><?= t("tue") ?></span>
                                <span><?= t("wed") ?></span>
                                <span><?= t("thu") ?></span>
                                <span><?= t("fri") ?></span>
                                <span><?= t("sat") ?></span>
                                <span><?= t("sun") ?></span>

                            </section>

                            <section
                                class="date-picker-days"
                                id="datePickerDays">
                            </section>

                            <footer class="date-picker-footer">

                                <button type="button" id="clearDate">
                                    <?= t("clear") ?>
                                </button>

                                <button type="button" id="todayDate">
                                    <?= t("today") ?>
                                </button>

                            </footer>

                        </section>

                    </section>

                    <label for="eventColor"><?= t("event_color") ?></label>

                    <input
                        type="color"
                        id="eventColor"
                        name="event_color"
                        value="#f6d979">

                    <button type="submit" name="add_event">
                        <?= t("add_event") ?>
                    </button>

                </form>

            </aside>

        </section>

    </main>
<?php include __DIR__ . "/includes/cookie_banner.php"; 
include __DIR__ . "/copyright.php"; ?>
</body>
</html>
