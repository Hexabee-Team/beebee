<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/languages.php";
require_once __DIR__ . "/includes/database.php";

$userId = (int) $_SESSION["user_id"];
$topbarSearchPlaceholder = t("search_projects");
$topbarClass = "projects-topbar";
$error = "";
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// load teams available to the current user
$teamStmt = $pdo->prepare(
    "SELECT teams.id, teams.name
     FROM teams
     INNER JOIN team_members
        ON team_members.team_id = teams.id
     WHERE team_members.user_id = :user_id
     ORDER BY teams.name"
);

$teamStmt->execute(["user_id" => $userId]);
$userTeams = $teamStmt->fetchAll(PDO::FETCH_ASSOC);

// project creation
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $csrfToken = $_POST["csrf_token"] ?? "";
    $action = $_POST["action"] ?? "create_project";

    if (!hash_equals($_SESSION["csrf_token"], $csrfToken)) {
        $error = "Invalid request.";

    } elseif ($action === "add_deadline") {
        $projectId = (int) ($_POST["project_id"] ?? 0);
        $deadlineTitle = trim($_POST["deadline_title"] ?? "");
        $deadlineDate = $_POST["deadline_date"] ?? "";
        $dateObject = DateTime::createFromFormat("!Y-m-d", $deadlineDate);

        if ($projectId <= 0) {
            $error = "Invalid project.";

        } elseif ($deadlineTitle === "" || mb_strlen($deadlineTitle) > 150) {
            $error = "Deadline name is required and must be under 150 characters.";

        } elseif (!$dateObject || $dateObject->format("Y-m-d") !== $deadlineDate) {
            $error = "Please select a valid date.";

        } else {
            $projectAccess = $pdo->prepare("
                SELECT p.id
                FROM projects p
                INNER JOIN team_members tm ON tm.team_id = p.team_id
                WHERE p.id = :project_id
                  AND tm.user_id = :user_id
                LIMIT 1
            ");

            $projectAccess->execute([
                "project_id" => $projectId,
                "user_id" => $userId
            ]);

            if (!$projectAccess->fetch()) {
                $error = "Project not found or access denied.";

            } else {
                $insertDeadline = $pdo->prepare("
                    INSERT INTO deadlines
                        (project_id, title, deadline_date, status)
                    VALUES
                        (:project_id, :title, :deadline_date, 'pending')
                ");

                $insertDeadline->execute([
                    "project_id" => $projectId,
                    "title" => $deadlineTitle,
                    "deadline_date" => $deadlineDate
                ]);

                $_SESSION["project_message"] = "Deadline added successfully.";
                header("Location: projects.php");
                exit;
            }
        }

    } elseif ($action === "delete_project") {
        $projectId = (int) ($_POST["project_id"] ?? 0);

        if ($projectId <= 0) {
            $error = "Invalid project.";
        } else {
            try {
                $deleteProject = $pdo->prepare("
                    DELETE FROM projects
                    WHERE id = :project_id
                      AND created_by = :user_id
                      AND EXISTS (
                          SELECT 1
                          FROM team_members tm
                          WHERE tm.team_id = projects.team_id
                            AND tm.user_id = :member_id
                      )
                ");

                $deleteProject->execute([
                    "project_id" => $projectId,
                    "user_id" => $userId,
                    "member_id" => $userId
                ]);

                $_SESSION["project_message"] =
                    $deleteProject->rowCount() > 0
                    ? "Project deleted successfully."
                    : "Project could not be deleted or you do not have permission.";

                header("Location: projects.php");
                exit;

            } catch (PDOException $e) {
                error_log($e->getMessage());

                $_SESSION["project_message"] =
                    "Project could not be deleted because related records may exist.";

                header("Location: projects.php");
                exit;
            }
        }

    } else {
        /* create project */
        $projectName = trim($_POST["name"] ?? "");
        $description = trim($_POST["description"] ?? "");
        $teamId = (int) ($_POST["team_id"] ?? 0);

        if ($projectName === "") {
            $error = "Project name is required.";

        } elseif (mb_strlen($projectName) > 60) {
            $error = "Project name is too long.";

        } elseif (!in_array(
            $teamId,
            array_map('intval', array_column($userTeams, "id")),
            true
        )) {
            $error = "Please select a valid team.";

        } else {
            try {
                $insertProject = $pdo->prepare(
                    "INSERT INTO projects
                        (team_id, name, description, status, created_by)
                     VALUES
                        (:team_id, :name, :description, 'ongoing', :created_by)"
                );

                $insertProject->execute([
                    "team_id" => $teamId,
                    "name" => $projectName,
                    "description" => $description,
                    "created_by" => $userId
                ]);

                $_SESSION["project_message"] = "Project created successfully.";
                header("Location: projects.php");
                exit;

            } catch (PDOException $e) {
                error_log($e->getMessage());
                $error = "Project could not be created.";
            }
        }
    }
}
// success msg
$success = $_SESSION["project_message"] ?? "";
unset($_SESSION["project_message"]);

// load projects
$stmt = $pdo->prepare(
    "SELECT
        p.id,
        p.name,
        p.description,
        p.status,
        p.cover_url,
        p.created_at,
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
    INNER JOIN team_members tm
        ON tm.team_id = p.team_id
    LEFT JOIN tasks t
        ON t.project_id = p.id
    WHERE tm.user_id = :user_id
    GROUP BY
        p.id,
        p.name,
        p.description,
        p.status,
        p.cover_url,
        p.created_at
    ORDER BY p.created_at DESC"
);

$stmt->execute(["user_id" => $userId]);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
/* load project deadlines */

$deadlinesStmt = $pdo->prepare("
    SELECT
        d.id,
        d.project_id,
        d.title,
        d.deadline_date,
        d.status
    FROM deadlines d
    INNER JOIN projects p
        ON p.id = d.project_id
    INNER JOIN team_members tm
        ON tm.team_id = p.team_id
    WHERE tm.user_id = :user_id
    ORDER BY d.deadline_date ASC
");

$deadlinesStmt->execute([
    "user_id" => $userId
]);

$allDeadlines = $deadlinesStmt->fetchAll(PDO::FETCH_ASSOC);

$deadlinesByProject = [];

foreach ($allDeadlines as $deadline) {
    $deadlinesByProject[$deadline["project_id"]][] = $deadline;
}
foreach ($projects as &$project) {
    $project["description"] = $project["description"] ?? "";
    $project["theme"] = "portfolio";
}
unset($project);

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
     <link rel="stylesheet" href="assets/css/copyright.css">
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
                        data-description="<?= htmlspecialchars(strtolower($project["description"]), ENT_QUOTES, "UTF-8") ?>">

                        <div class="project-preview project-preview--<?= htmlspecialchars($project["theme"], ENT_QUOTES, "UTF-8") ?>">

                            <img src="buttons/projects.png" alt="">

                        </div>


                        <section class="project-card-content">

                            <header class="project-card-heading">

                                <section>

                                    <h2>
                                        <?= htmlspecialchars($project["name"], ENT_QUOTES, "UTF-8") ?>
                                    </h2>

                                    <p>
                                        <?= htmlspecialchars($project["description"], ENT_QUOTES, "UTF-8") ?>
                                    </p>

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

                                        <button type="button" data-menu-action="open">
                                            <?= t("open_project") ?>
                                        </button>

                                        <button type="button" data-menu-action="edit">
                                            <?= t("edit_project") ?>
                                        </button>

                                        <button type="button" data-menu-action="archive">
                                            <?= t("archive") ?>
                                        </button>
                                        <form method="POST" action="projects.php" onsubmit="return confirm('Are you sure you want to delete this project?');">

                                        <input type="hidden" name="csrf_token"
                                            value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>">

                                        <input type="hidden" name="action" value="delete_project">

                                        <input type="hidden" name="project_id"
                                            value="<?= (int) $project["id"] ?>">

                                       <button type="submit" class="project-delete-button">
                                        <?= t("delete_project") ?>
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
                                    <?= (int) $project["completed_tasks"] ?>/<?= (int) $project["total_tasks"] ?>
                                    <?= t("tasks_count") ?>
                                </span>

                            </section>

                        </section>

                    </article>

                <?php endforeach; ?>

            </section>


            <p class="projects-empty-state" id="projectsEmpty" hidden>
                <?= t("no_projects") ?>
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
            <input
                 type="hidden"
                 name="csrf_token"
                 value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>">

                <label for="newProjectName"><?= t("project_name") ?></label>
                <input
                    id="newProjectName"
                    name="name"
                    type="text"
                    maxlength="60"
                    required>
            
                <label for="projectTeam">Team</label>
                <select id="projectTeam" name="team_id" required>
                    <option value="">Select a team</option>
                    <?php foreach ($userTeams as $team): ?>
                        <option value="<?= (int) $team["id"] ?>">
                            <?= htmlspecialchars($team["name"], ENT_QUOTES, "UTF-8") ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="newProjectDescription"><?= t("description") ?></label>
                <input
                    id="newProjectDescription"
                    name="description"
                    type="text"
                    maxlength="100"
                    placeholder="<?= t("project_description_placeholder") ?>">

                <button
                    class="new-project-button modal-submit"
                    type="submit">
                    <?= t("create_project") ?>
                </button>

            </form>

        </section>

    </section>
<?php include __DIR__ . "/includes/cookie_banner.php"; 
include __DIR__ . "/copyright.php"; ?>
</body>
</html>
