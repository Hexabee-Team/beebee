<?php

require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/languages.php";
require_once __DIR__ . "/includes/queries.php";
require_once __DIR__ . "/includes/layout.php";

$user = require_login();
$userId = (int) $user["id"];

/* aktuálny mesiac a rok */

$month = isset($_GET["month"]) ? (int) $_GET["month"] : (int) date("n");
$year = isset($_GET["year"]) ? (int) $_GET["year"] : (int) date("Y");

if ($month < 1 || $month > 12) {
    $month = (int) date("n");
}

if ($year < 2000 || $year > 2100) {
    $year = (int) date("Y");
}

/* pridanie / zmazanie udalosti alebo termínu */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    csrf_verify();

    if (isset($_POST["add_event"])) {

        $title = trim($_POST["title"] ?? "");
        $eventDate = $_POST["event_date"] ?? "";
        $type = $_POST["item_type"] ?? "event";

        $dateObject = DateTime::createFromFormat("!Y-m-d", $eventDate);
        $validDate = $dateObject !== false && $dateObject->format("Y-m-d") === $eventDate;

        if ($title === "" || mb_strlen($title) > 150 || !$validDate) {

            flash("error", t("msg_invalid_input"));

        } elseif ($type === "deadline") {

            $ok = create_deadline(
                $userId,
                (int) ($_POST["project_id"] ?? 0),
                $title,
                $eventDate
            );

            flash($ok ? "success" : "error", t($ok ? "msg_event_saved" : "msg_not_allowed"));

        } else {

            $teamId = (int) ($_POST["team_id"] ?? 0);

            if (team_role($userId, $teamId) === null) {
                flash("error", t("msg_not_allowed"));
            } else {
                create_event($userId, $teamId, $title, $eventDate);
                flash("success", t("msg_event_saved"));
            }
        }

    } elseif (isset($_POST["delete_event"])) {

        $ok = delete_calendar_item(
            $userId,
            $_POST["item_kind"] ?? "",
            (int) ($_POST["item_id"] ?? 0)
        );

        flash($ok ? "success" : "error", t($ok ? "msg_deleted" : "msg_not_allowed"));
    }

    redirect("calendar.php?month=$month&year=$year");
}

/* údaje o mesiaci */

$firstDay = mktime(0, 0, 0, $month, 1, $year);

$monthName = date("F Y", $firstDay);

$previous = strtotime("-1 month", $firstDay);
$next = strtotime("+1 month", $firstDay);

/* kalendár začína pondelkom */

$startDay = (int) date("N", $firstDay);

$calendarStart = strtotime(
    "-" . ($startDay - 1) . " days",
    $firstDay
);

/* udalosti a termíny zobrazené v mriežke (6 týždňov), zoskupené podľa dňa */

$itemsByDate = [];

foreach (
    calendar_items(
        $userId,
        date("Y-m-d", $calendarStart),
        date("Y-m-d", strtotime("+41 days", $calendarStart))
    ) as $item
) {
    $itemsByDate[$item["date"]][] = $item;
}

/* údaje pre formulár na pridanie */

$teams = user_teams($userId);
$projects = user_projects($userId);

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

    <script src="assets/js/script.js" defer></script>
    <script src="assets/js/calendar.js" defer></script>

</head>

<body>

    <!-- bočný panel -->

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

    <!-- hlavný obsah -->

    <main id="mainContent">

        <?php include __DIR__ . "/topbar.php"; ?>

        <section class="calendar-page">

            <?php render_flash(); ?>

            <!-- kalendár -->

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

                <!-- tabuľka kalendára -->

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

                                        <?php foreach ($itemsByDate[$date] ?? [] as $event): ?>

                                            <?php

                                            $eventColor = team_color($event["team_id"]);
                                            $eventTitle = $event["title"];

                                            ?>

                                            <article
                                                class="calendar-event"
                                                title="<?= e($event["team_name"]) ?>"
                                                style="background-color: <?= e($eventColor) ?>;<?= $event["done"] ? " opacity: .55;" : "" ?>">

                                                <span>
                                                    <?= $event["kind"] === "deadline" ? "⚑ " : "" ?><?= nl2br(e($eventTitle)) ?>
                                                </span>

                                                <form method="POST">

                                                    <?= csrf_field() ?>

                                                    <input type="hidden" name="item_kind" value="<?= e($event["kind"]) ?>">
                                                    <input type="hidden" name="item_id" value="<?= (int) $event["id"] ?>">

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

                                        <?php endforeach; ?>

                                    </td>

                                <?php endfor; ?>

                            </tr>

                        <?php endfor; ?>

                    </tbody>

                </table>

            </section>

            <!-- panel na pridanie udalosti -->

            <aside class="event-sidebar">

                <h2><?= t("add_event") ?></h2>

                <form method="POST" id="eventForm">

                    <?= csrf_field() ?>

                    <label for="eventType"><?= t("type") ?></label>

                    <select id="eventType" name="item_type">
                        <option value="event"><?= t("event") ?></option>
                        <option value="deadline"><?= t("deadline") ?></option>
                    </select>

                    <label for="eventTeam"><?= t("team") ?></label>

                    <select id="eventTeam" name="team_id">
                        <?php foreach ($teams as $team): ?>
                            <option value="<?= (int) $team["id"] ?>"><?= e($team["name"]) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label for="eventProject"><?= t("deadline_project") ?></label>

                    <select id="eventProject" name="project_id">
                        <?php foreach ($projects as $project): ?>
                            <option value="<?= (int) $project["id"] ?>">
                                <?= e($project["name"]) ?> (<?= e($project["team_name"]) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label for="eventTitle"><?= t("event_name") ?></label>

                    <textarea
                        id="eventTitle"
                        name="title"
                        placeholder="<?= t("event_name_placeholder") ?>"
                        rows="3"
                        required></textarea>

                    <label><?= t("date") ?></label>

                    <!-- vlastný výber dátumu -->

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

                    <button type="submit" name="add_event">
                        <?= t("add_event") ?>
                    </button>

                </form>

            </aside>

        </section>

    </main>

</body>
</html>
