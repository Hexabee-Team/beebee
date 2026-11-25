<?php

require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/languages.php";
require_once __DIR__ . "/includes/queries.php";
require_once __DIR__ . "/includes/layout.php";

$user = require_login();
$userId = (int) $user["id"];

$teams = user_teams($userId);

/* vybraný tím: musí to byť tím, ktorého je používateľ členom */

$teamId = (int) ($_GET["team"] ?? $_POST["return_team"] ?? 0);

if ($teamId === 0 || team_role($userId, $teamId) === null) {
    $teamId = count($teams) > 0 ? (int) $teams[0]["id"] : 0;
}

$projects = $teamId > 0 ? team_projects($teamId) : [];

/* voliteľný filter projektu: projekt musí patriť do vybraného tímu */

$projectFilter = (int) ($_GET["project"] ?? $_POST["return_project"] ?? 0);

if (!in_array($projectFilter, array_map("intval", array_column($projects, "id")), true)) {
    $projectFilter = 0;
}

$backUrl = "tasks.php?team=" . $teamId . ($projectFilter > 0 ? "&project=" . $projectFilter : "");

/* pridanie úlohy / presun úlohy */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    csrf_verify();

    $action = $_POST["action"] ?? "";

    if ($action === "add_task") {

        $title = trim($_POST["title"] ?? "");
        $dueDate = trim($_POST["due_date"] ?? "");

        if ($teamId === 0 || team_role($userId, $teamId) === null) {

            flash("error", t("msg_not_allowed"));

        } elseif ($title === "" || mb_strlen($title) > 190) {

            flash("error", t("msg_invalid_input"));

        } else {

            try {
                create_task(
                    $userId,
                    $teamId,
                    $title,
                    (int) ($_POST["project_id"] ?? 0) ?: null,
                    (int) ($_POST["assigned_to"] ?? 0) ?: null,
                    $dueDate !== "" ? $dueDate : null,
                    $_POST["priority"] ?? "medium"
                );

                flash("success", t("msg_task_created"));

            } catch (InvalidArgumentException $e) {
                flash("error", t("msg_invalid_input"));
            }
        }

    } elseif ($action === "move_task") {

        $ok = move_task(
            $userId,
            (int) ($_POST["task_id"] ?? 0),
            $_POST["status"] ?? ""
        );

        flash($ok ? "success" : "error", t($ok ? "msg_task_moved" : "msg_not_allowed"));
    }

    redirect($backUrl);
}

$board = $teamId > 0 ? tasks_board($teamId, $projectFilter > 0 ? $projectFilter : null) : [];
$members = $teamId > 0 ? team_members($teamId) : [];

/* tlačidlá na karte podľa stĺpca: [nový stav, kľúč prekladu] */

$moves = [
    "todo"        => [["in_progress", "action_start"]],
    "in_progress" => [["todo", "action_back_todo"], ["done", "action_done"]],
    "done"        => [["in_progress", "action_reopen"]],
];

$columns = [
    "todo"        => "status_todo",
    "in_progress" => "status_in_progress",
    "done"        => "status_done",
];

$topbarSearchPlaceholder = t("search_teams_projects_tasks");

render_head(t("tasks"), ["pages.css"]);
render_sidebar("tasks");

?>

<main id="mainContent" class="projects-main">

    <?php include __DIR__ . "/topbar.php"; ?>

    <section class="projects-page">

        <h1 class="page-heading"><?= e(t("tasks")) ?></h1>

        <?php render_flash(); ?>

        <?php if (count($teams) === 0): ?>

            <p class="empty-state">
                <?= e(t("no_teams")) ?>
                <a class="link-button" href="teams.php"><?= e(t("my_teams")) ?> →</a>
            </p>

        <?php else: ?>

            <nav class="team-tabs" aria-label="<?= e(t("team")) ?>">

                <?php foreach ($teams as $team): ?>
                    <a
                        href="tasks.php?team=<?= (int) $team["id"] ?>"
                        class="<?= (int) $team["id"] === $teamId ? "active" : "" ?>">
                        <?= e($team["name"]) ?>
                    </a>
                <?php endforeach; ?>

            </nav>

            <?php if (count($projects) > 0): ?>

                <nav class="team-tabs" aria-label="<?= e(t("project")) ?>">

                    <a href="tasks.php?team=<?= $teamId ?>" class="<?= $projectFilter === 0 ? "active" : "" ?>">
                        <?= e(t("all_projects")) ?>
                    </a>

                    <?php foreach ($projects as $project): ?>
                        <a
                            href="tasks.php?team=<?= $teamId ?>&amp;project=<?= (int) $project["id"] ?>"
                            class="<?= (int) $project["id"] === $projectFilter ? "active" : "" ?>">
                            <?= e($project["name"]) ?>
                        </a>
                    <?php endforeach; ?>

                </nav>

            <?php endif; ?>

            <details class="page-card" style="margin-bottom: 18px;">

                <summary><?= e(t("add_task")) ?></summary>

                <form class="stack-form" method="POST" action="tasks.php">

                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_task">
                    <input type="hidden" name="return_team" value="<?= $teamId ?>">
                    <input type="hidden" name="return_project" value="<?= $projectFilter ?>">

                    <label for="taskTitle"><?= e(t("task_title")) ?></label>
                    <input type="text" id="taskTitle" name="title" maxlength="190" required>

                    <label for="taskProject"><?= e(t("project")) ?></label>
                    <select id="taskProject" name="project_id">
                        <option value="0"><?= e(t("no_project")) ?></option>
                        <?php foreach ($projects as $project): ?>
                            <option
                                value="<?= (int) $project["id"] ?>"
                                <?= (int) $project["id"] === $projectFilter ? "selected" : "" ?>>
                                <?= e($project["name"]) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label for="taskAssignee"><?= e(t("assignee")) ?></label>
                    <select id="taskAssignee" name="assigned_to">
                        <option value="0"><?= e(t("unassigned")) ?></option>
                        <?php foreach ($members as $member): ?>
                            <option value="<?= (int) $member["id"] ?>"><?= e($member["name"]) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label for="taskDue"><?= e(t("due_date")) ?></label>
                    <input type="date" id="taskDue" name="due_date">

                    <label for="taskPriority"><?= e(t("priority")) ?></label>
                    <select id="taskPriority" name="priority">
                        <option value="low"><?= e(t("priority_low")) ?></option>
                        <option value="medium" selected><?= e(t("priority_medium")) ?></option>
                        <option value="high"><?= e(t("priority_high")) ?></option>
                    </select>

                    <button class="primary-button" type="submit"><?= e(t("add_task")) ?></button>

                </form>

            </details>

            <section class="kanban">

                <?php foreach ($columns as $status => $labelKey): ?>

                    <section class="kanban-column" id="column-<?= e($status) ?>">

                        <header>
                            <h2><?= e(t($labelKey)) ?></h2>
                            <span class="kanban-count"><?= count($board[$status] ?? []) ?></span>
                        </header>

                        <?php if (count($board[$status] ?? []) === 0): ?>
                            <p class="empty-state"><?= e(t("no_tasks")) ?></p>
                        <?php endif; ?>

                        <?php foreach ($board[$status] ?? [] as $task): ?>

                            <article class="task-card">

                                <h3><?= e($task["title"]) ?></h3>

                                <?php if ($task["project_name"] !== null): ?>
                                    <p><?= e($task["project_name"]) ?></p>
                                <?php endif; ?>

                                <section class="task-meta">

                                    <span class="badge badge--<?= e($task["priority"]) ?>">
                                        <?= e(t("priority_" . $task["priority"])) ?>
                                    </span>

                                    <span>
                                        <?= $task["assignee_name"] !== null ? e($task["assignee_name"]) : e(t("unassigned")) ?>
                                    </span>

                                    <?php if ($task["due_date"] !== null): ?>
                                        <span class="task-due">
                                            <img src="buttons/calendar.png" class="task-due-icon" width="23" height="23" alt="<?= e(t("due_date")) ?>">
                                            <?= e($task["due_date"]) ?>
                                        </span>
                                    <?php endif; ?>

                                </section>

                                <?php if ((int) $task["subtasks_total"] > 0): ?>

                                    <section
                                        class="task-progress"
                                        role="progressbar"
                                        aria-valuemin="0"
                                        aria-valuemax="100"
                                        aria-valuenow="<?= (int) $task["progress_pct"] ?>">
                                        <span style="width: <?= (int) $task["progress_pct"] ?>%"></span>
                                    </section>

                                    <small>
                                        <?= (int) $task["progress_pct"] ?>%
                                        (<?= (int) $task["subtasks_done"] ?>/<?= (int) $task["subtasks_total"] ?>)
                                    </small>

                                <?php endif; ?>

                                <section class="task-actions">

                                    <?php foreach ($moves[$status] as [$newStatus, $actionKey]): ?>

                                        <form method="POST" action="tasks.php">

                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="move_task">
                                            <input type="hidden" name="task_id" value="<?= (int) $task["id"] ?>">
                                            <input type="hidden" name="status" value="<?= e($newStatus) ?>">
                                            <input type="hidden" name="return_team" value="<?= $teamId ?>">
                                            <input type="hidden" name="return_project" value="<?= $projectFilter ?>">

                                            <button class="link-button" type="submit"><?= e(t($actionKey)) ?></button>

                                        </form>

                                    <?php endforeach; ?>

                                </section>

                            </article>

                        <?php endforeach; ?>

                    </section>

                <?php endforeach; ?>

            </section>

        <?php endif; ?>

    </section>

</main>

</body>
</html>
