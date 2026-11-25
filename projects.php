<?php

require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/languages.php";
require_once __DIR__ . "/includes/queries.php";

$user = require_login();
$userId = (int) $user["id"];

$topbarSearchPlaceholder = t("search_projects");

/* vytvorenie projektu / zmena stavu projektu */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    csrf_verify();

    $action = $_POST["action"] ?? "";

    if ($action === "create_project") {

        $teamId = (int) ($_POST["team_id"] ?? 0);
        $name = trim($_POST["name"] ?? "");
        $description = trim($_POST["description"] ?? "");

        if ($name === "" || mb_strlen($name) > 60 || mb_strlen($description) > 100) {
            flash("error", t("msg_invalid_input"));
        } elseif (team_role($userId, $teamId) === null) {
            flash("error", t("msg_not_allowed"));
        } else {
            create_project($userId, $teamId, $name, $description);
            flash("success", t("msg_project_created"));
        }

    } elseif ($action === "set_status") {

        $ok = set_project_status(
            $userId,
            (int) ($_POST["project_id"] ?? 0),
            $_POST["status"] ?? ""
        );

        flash($ok ? "success" : "error", t($ok ? "msg_project_updated" : "msg_not_allowed"));
    }

    redirect("projects.php");
}

/* údaje z databázy */

$projects = user_projects($userId);
$teams = user_teams($userId);

?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLanguage, ENT_QUOTES, 'UTF-8') ?>">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= t("projects") ?> | HEXABEE</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/projects.css">
    <link rel="stylesheet" href="assets/css/topbar.css">

    <script src="assets/js/script.js" defer></script>
    <script src="assets/js/projects.js" defer></script>

</head>

<body class="projects-body">

    <aside id="sidebar">

        <a href="index.php" id="sidebarlogo">
            <img src="assets/logo.png" id="iconLogo" alt="HEXABEE logo">
            <span>HEXABEE</span>
        </a>

        <nav id="sidebarNav">

            <a href="index.php" class="nav-item">
                <img src="buttons/home_buttons.png" class="nav-icon" alt="">
                <span><?= t("dashboard") ?></span>
            </a>

            <a href="teams.php" class="nav-item">
                <img src="buttons/members.png" class="nav-icon" alt="">
                <span><?= t("my_teams") ?></span>
            </a>

            <a href="projects.php" class="nav-item active" aria-current="page">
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


    <main id="mainContent" class="projects-main">

        <?php include __DIR__ . "/topbar.php"; ?>

        <section class="projects-page">

            <?php render_flash(); ?>

            <section class="projects-toolbar">

                <section class="project-filters" role="group" aria-label="<?= t("filter_projects") ?>">

                    <button
                        class="filter-button active"
                        type="button"
                        data-filter="all"
                        aria-pressed="true">
                        <?= t("all") ?>
                    </button>

                    <button
                        class="filter-button"
                        type="button"
                        data-filter="ongoing"
                        aria-pressed="false">
                        <?= t("ongoing") ?>
                    </button>

                    <button
                        class="filter-button"
                        type="button"
                        data-filter="completed"
                        aria-pressed="false">
                        <?= t("completed") ?>
                    </button>

                </section>

                <section class="projects-actions">

                    <button
                        class="new-project-button"
                        id="openProjectModal"
                        type="button">

                        <span aria-hidden="true">+</span>
                        <?= t("new_project") ?>

                    </button>

                </section>

            </section>


            <section class="projects-grid" id="projectsGrid">

                <?php foreach ($projects as $project): ?>

                    <article
                        class="project-card"
                        data-status="<?= htmlspecialchars($project["status"], ENT_QUOTES, "UTF-8") ?>"
                        data-name="<?= htmlspecialchars(strtolower($project["name"]), ENT_QUOTES, "UTF-8") ?>"
                        data-description="<?= htmlspecialchars(strtolower((string) $project["description"]), ENT_QUOTES, "UTF-8") ?>">

                        <section class="project-preview project-preview--<?= htmlspecialchars($project["theme"], ENT_QUOTES, "UTF-8") ?>">

                            <img src="buttons/projects.png" alt="">

                        </section>


                        <section class="project-card-content">

                            <header class="project-card-heading">

                                <section>

                                    <h2>
                                        <?= htmlspecialchars($project["name"], ENT_QUOTES, "UTF-8") ?>
                                    </h2>

                                    <p>
                                        <?= htmlspecialchars((string) $project["description"], ENT_QUOTES, "UTF-8") ?>
                                    </p>

                                    <small><?= e($project["team_name"]) ?></small>

                                </section>


                                <section class="project-menu-wrap">

                                    <button
                                        class="project-menu-button"
                                        type="button"
                                        aria-label="<?= t("more_options") ?> <?= htmlspecialchars($project["name"], ENT_QUOTES, "UTF-8") ?>"
                                        aria-expanded="false">
                                        •••
                                    </button>

                                    <section class="project-menu">

                                        <a href="tasks.php?team=<?= (int) $project["team_id"] ?>&project=<?= (int) $project["id"] ?>">
                                            <?= t("open_project") ?>
                                        </a>

                                        <form method="POST" action="projects.php">

                                            <?= csrf_field() ?>

                                            <input type="hidden" name="action" value="set_status">
                                            <input type="hidden" name="project_id" value="<?= (int) $project["id"] ?>">
                                            <input type="hidden" name="status"
                                                   value="<?= $project["status"] === "completed" ? "ongoing" : "completed" ?>">

                                            <button type="submit">
                                                <?= t($project["status"] === "completed" ? "reopen_project" : "mark_completed") ?>
                                            </button>

                                        </form>

                                    </section>

                                </section>

                            </header>


                            <section class="project-progress-row">

                                <section
                                    class="project-progress-track"
                                    role="progressbar"
                                    aria-label="<?= htmlspecialchars($project["name"], ENT_QUOTES, "UTF-8") ?> progress"
                                    aria-valuemin="0"
                                    aria-valuemax="100"
                                    aria-valuenow="<?= (int) $project["progress"] ?>">

                                    <span style="width: <?= (int) $project["progress"] ?>%"></span>

                                </section>

                                <span class="project-progress-percent">
                                    <?= (int) $project["progress"] ?>%
                                </span>

                                <span class="project-task-count">
                                    <?= (int) $project["done_tasks"] ?>/<?= (int) $project["total_tasks"] ?>
                                    <?= t("tasks_count") ?>
                                </span>

                            </section>

                        </section>

                    </article>

                <?php endforeach; ?>

            </section>


            <p class="projects-empty-state" id="projectsEmpty" <?= count($projects) > 0 ? "hidden" : "" ?>>
                <?= t(count($projects) > 0 ? "no_projects" : "no_projects_yet") ?>
            </p>

        </section>

    </main>


    <section class="project-modal-backdrop" id="projectModal" hidden>

        <section
            class="project-modal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="projectModalTitle">

            <button
                class="modal-close"
                id="closeProjectModal"
                type="button"
                aria-label="<?= t("close") ?>">
                ×
            </button>

            <h2 id="projectModalTitle"><?= t("new_project") ?></h2>

            <p class="modal-description">
                <?= t("create_project_description") ?>
            </p>

            <form id="newProjectForm" method="POST" action="projects.php">

                <?= csrf_field() ?>

                <input type="hidden" name="action" value="create_project">

                <label for="newProjectTeam"><?= t("team") ?></label>

                <select id="newProjectTeam" name="team_id" required>

                    <?php foreach ($teams as $team): ?>
                        <option value="<?= (int) $team["id"] ?>"><?= e($team["name"]) ?></option>
                    <?php endforeach; ?>

                </select>

                <?php if (count($teams) === 0): ?>
                    <p class="modal-note"><?= t("no_teams_for_project") ?></p>
                <?php endif; ?>

                <label for="newProjectName"><?= t("project_name") ?></label>

                <input
                    id="newProjectName"
                    name="name"
                    type="text"
                    maxlength="60"
                    placeholder="<?= t("website_redesign_placeholder") ?>"
                    required>

                <label for="newProjectDescription"><?= t("description") ?></label>

                <input
                    id="newProjectDescription"
                    name="description"
                    type="text"
                    maxlength="100"
                    placeholder="<?= t("project_description_placeholder") ?>">

                <button
                    class="new-project-button modal-submit"
                    type="submit"
                    <?= count($teams) === 0 ? "disabled" : "" ?>>
                    <?= t("create_project") ?>
                </button>

            </form>

        </section>

    </section>

</body>
</html>
