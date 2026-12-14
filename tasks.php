<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/languages.php';

$userId = (int)($_SESSION['user_id'] ?? 0);
$topbarSearchPlaceholder = t('search');
$topbarClass = 'tasks-topbar';

$dateFormat    = ($currentLanguage === 'sk') ? 'j. n. Y' : 'M j, Y';
$commentFormat = ($currentLanguage === 'sk') ? 'j. n. · H:i' : 'M j · H:i';

if ($userId <= 0) {
    header('Location: login.php');
    exit;
}

if (!isset($pdo) || !$pdo instanceof PDO) {
    http_response_code(500);
    exit('Database connection ($pdo) was not found.');
}

if (empty($_SESSION['csrf_tasks'])) {
    $_SESSION['csrf_tasks'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['csrf_tasks'];
$error = '';
$success = '';

function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function canAccessTask(PDO $pdo, int $taskId, int $userId): bool {
    $q = $pdo->prepare(
        'SELECT 1
         FROM tasks t
         INNER JOIN team_members tm
            ON tm.team_id = t.team_id
            AND tm.user_id = :uid
         WHERE t.id = :tid
         LIMIT 1'
    );

    $q->execute([
        'uid' => $userId,
        'tid' => $taskId
    ]);

    return (bool)$q->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string)($_POST['csrf_token'] ?? ''))) {
        $error = t('session_expired');
    } else {
        try {
            $action = (string)($_POST['action'] ?? '');

            /* create and update task */
            if ($action === 'save_task') {
                $taskId = (int)($_POST['task_id'] ?? 0);
                $teamId = (int)($_POST['team_id'] ?? 0);
                $projectId = (int)($_POST['project_id'] ?? 0);
                $assigneeId = (int)($_POST['assigned_to'] ?? 0);

                $title = trim((string)($_POST['title'] ?? ''));
                $description = trim((string)($_POST['description'] ?? ''));
                $status = (string)($_POST['status'] ?? 'todo');
                $priority = (string)($_POST['priority'] ?? 'medium');
                $dueDate = trim((string)($_POST['due_date'] ?? ''));

                if ($title === '' || mb_strlen($title) > 190) {
                    throw new RuntimeException(t('task_name_required'));
                }

                if (!in_array($status, ['todo', 'in_progress', 'done'], true)) {
                    throw new RuntimeException(t('invalid_task_status'));
                }

                if (!in_array($priority, ['low', 'medium', 'high'], true)) {
                    throw new RuntimeException(t('invalid_task_priority'));
                }

                $member = $pdo->prepare(
                    'SELECT 1 FROM team_members
                     WHERE team_id = :team AND user_id = :user'
                );
                $member->execute([
                    'team' => $teamId,
                    'user' => $userId
                ]);

                if (!$member->fetchColumn()) {
                    throw new RuntimeException(t('not_team_member'));
                }

                if ($projectId > 0) {
                    $project = $pdo->prepare(
                        'SELECT 1 FROM projects
                         WHERE id = :project AND team_id = :team'
                    );
                    $project->execute([
                        'project' => $projectId,
                        'team' => $teamId
                    ]);

                    if (!$project->fetchColumn()) {
                        throw new RuntimeException(t('project_not_in_team'));
                    }
                }

                if ($assigneeId > 0) {
                    $assignee = $pdo->prepare(
                        'SELECT 1 FROM team_members
                         WHERE team_id = :team AND user_id = :user'
                    );
                    $assignee->execute([
                        'team' => $teamId,
                        'user' => $assigneeId
                    ]);

                    if (!$assignee->fetchColumn()) {
                        throw new RuntimeException(t('assignee_not_in_team'));
                    }
                }

                if ($dueDate !== '') {
                    $date = DateTime::createFromFormat('Y-m-d', $dueDate);

                    if (!$date || $date->format('Y-m-d') !== $dueDate) {
                        throw new RuntimeException(t('invalid_due_date'));
                    }
                }

                $projectId = $projectId > 0 ? $projectId : null;
                $assigneeId = $assigneeId > 0 ? $assigneeId : null;
                $description = $description === '' ? null : $description;
                $dueDate = $dueDate === '' ? null : $dueDate;

                $completedAt = $status === 'done'
                    ? date('Y-m-d H:i:s')
                    : null;

                if ($taskId > 0) {
                    if (!canAccessTask($pdo, $taskId, $userId)) {
                        throw new RuntimeException(t('cannot_edit_task'));
                    }

                    $q = $pdo->prepare(
                        'UPDATE tasks
                         SET team_id = :team,
                             project_id = :project,
                             title = :title,
                             description = :description,
                             status = :status,
                             priority = :priority,
                             assigned_to = :assignee,
                             due_date = :due,
                             completed_at = :completed
                         WHERE id = :id'
                    );

                    $q->execute([
                        'team' => $teamId,
                        'project' => $projectId,
                        'title' => $title,
                        'description' => $description,
                        'status' => $status,
                        'priority' => $priority,
                        'assignee' => $assigneeId,
                        'due' => $dueDate,
                        'completed' => $completedAt,
                        'id' => $taskId
                    ]);

                    $success = t('task_updated');
                } else {
                    $q = $pdo->prepare(
                        'INSERT INTO tasks
                            (team_id, project_id, title, description, status,
                             priority, assigned_to, created_by, due_date, completed_at)
                         VALUES
                            (:team, :project, :title, :description, :status,
                             :priority, :assignee, :creator, :due, :completed)'
                    );

                    $q->execute([
                        'team' => $teamId,
                        'project' => $projectId,
                        'title' => $title,
                        'description' => $description,
                        'status' => $status,
                        'priority' => $priority,
                        'assignee' => $assigneeId,
                        'creator' => $userId,
                        'due' => $dueDate,
                        'completed' => $completedAt
                    ]);

                    $success = t('task_created');
                }
            }

            /* add comment */
            elseif ($action === 'add_comment') {
                $taskId = (int)($_POST['task_id'] ?? 0);
                $body = trim((string)($_POST['body'] ?? ''));

                if (!canAccessTask($pdo, $taskId, $userId)) {
                    throw new RuntimeException(t('cannot_comment_task'));
                }

                if ($body === '' || mb_strlen($body) > 5000) {
                    throw new RuntimeException(t('comment_length_error'));
                }

                $q = $pdo->prepare(
                    'INSERT INTO comments (task_id, user_id, body)
                     VALUES (:task, :user, :body)'
                );

                $q->execute([
                    'task' => $taskId,
                    'user' => $userId,
                    'body' => $body
                ]);

                $success = t('comment_added');
            }

            /* status update */
            elseif ($action === 'quick_status') {
                $taskId = (int)($_POST['task_id'] ?? 0);
                $status = (string)($_POST['status'] ?? '');

                if (
                    !in_array($status, ['todo', 'in_progress', 'done'], true)
                    || !canAccessTask($pdo, $taskId, $userId)
                ) {
                    throw new RuntimeException(t('invalid_task_or_status'));
                }

                $q = $pdo->prepare(
                    'UPDATE tasks
                     SET status = :status,
                         completed_at = :completed
                     WHERE id = :id'
                );

                $q->execute([
                    'status' => $status,
                    'completed' => $status === 'done'
                        ? date('Y-m-d H:i:s')
                        : null,
                    'id' => $taskId
                ]);

                $success = t('task_status_updated');
            }

            /* delete task */
            elseif ($action === 'delete_task') {
                $taskId = (int)($_POST['task_id'] ?? 0);

                if (!canAccessTask($pdo, $taskId, $userId)) {
                    throw new RuntimeException(t('cannot_delete_task'));
                }

                $q = $pdo->prepare(
                    'DELETE FROM tasks
                     WHERE id = :id AND created_by = :uid'
                );

                $q->execute([
                    'id' => $taskId,
                    'uid' => $userId
                ]);

                if (!$q->rowCount()) {
                    throw new RuntimeException(t('only_creator_can_delete'));
                }

                $success = t('task_deleted');
            }

        } catch (Throwable $e) {
            $error = $e instanceof RuntimeException
                ? $e->getMessage()
                : t('task_general_error');
        }
    }
}

$q = $pdo->prepare(
    'SELECT t.id, t.name
     FROM teams t
     INNER JOIN team_members tm ON tm.team_id = t.id
     WHERE tm.user_id = :uid
     ORDER BY t.name'
);

$q->execute(['uid' => $userId]);
$teams = $q->fetchAll(PDO::FETCH_ASSOC);

$teamIds = array_map(
    static fn($team) => (int)$team['id'],
    $teams
);

$teamFilter = (int)($_GET['team'] ?? 0);
$statusFilter = (string)($_GET['status'] ?? 'all');
$priorityFilter = (string)($_GET['priority'] ?? 'all');
$search = trim((string)($_GET['q'] ?? ''));
$view = (string)($_GET['view'] ?? 'mine');

$where = [];
$params = ['member_uid' => $userId];

if ($teamFilter && in_array($teamFilter, $teamIds, true)) {
    $where[] = 't.team_id = :team_filter';
    $params['team_filter'] = $teamFilter;
}

if (in_array($statusFilter, ['todo', 'in_progress', 'done'], true)) {
    $where[] = 't.status = :status_filter';
    $params['status_filter'] = $statusFilter;
}

if (in_array($priorityFilter, ['low', 'medium', 'high'], true)) {
    $where[] = 't.priority = :priority_filter';
    $params['priority_filter'] = $priorityFilter;
}

if ($search !== '') {
    $where[] = '(t.title LIKE :search_title OR t.description LIKE :search_description)';
    $params['search_title'] = '%' . $search . '%';
    $params['search_description'] = '%' . $search . '%';
}

if ($view === 'mine') {
    $where[] = '(t.assigned_to = :assigned_uid OR t.created_by = :created_uid)';
    $params['assigned_uid'] = $userId;
    $params['created_uid'] = $userId;
}

$sql = '
    SELECT
        t.*,
        team.name AS team_name,
        p.name AS project_name,
        assignee.name AS assignee_name,
        creator.name AS creator_name,
        (
            SELECT COUNT(*)
            FROM comments c
            WHERE c.task_id = t.id
        ) AS comment_count
    FROM tasks t
    INNER JOIN team_members membership
        ON membership.team_id = t.team_id
        AND membership.user_id = :member_uid
    INNER JOIN teams team ON team.id = t.team_id
    LEFT JOIN projects p ON p.id = t.project_id
    LEFT JOIN users assignee ON assignee.id = t.assigned_to
    LEFT JOIN users creator ON creator.id = t.created_by
';

if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= "
    ORDER BY
        CASE t.status
            WHEN 'in_progress' THEN 1
            WHEN 'todo' THEN 2
            ELSE 3
        END,
        (t.due_date IS NULL),
        t.due_date ASC,
        t.updated_at DESC
";

$q = $pdo->prepare($sql);
$q->execute($params);
$tasks = $q->fetchAll(PDO::FETCH_ASSOC);

$selectedTask = null;
$comments = [];

$taskId = (int)($_GET['task'] ?? 0);

if ($taskId && canAccessTask($pdo, $taskId, $userId)) {
    $q = $pdo->prepare(
        'SELECT
            t.*,
            team.name AS team_name,
            p.name AS project_name,
            a.name AS assignee_name,
            u.name AS creator_name
         FROM tasks t
         INNER JOIN teams team ON team.id = t.team_id
         LEFT JOIN projects p ON p.id = t.project_id
         LEFT JOIN users a ON a.id = t.assigned_to
         LEFT JOIN users u ON u.id = t.created_by
         WHERE t.id = :id'
    );

    $q->execute(['id' => $taskId]);
    $selectedTask = $q->fetch(PDO::FETCH_ASSOC) ?: null;

    if ($selectedTask) {
        $q = $pdo->prepare(
            'SELECT
                c.*,
                u.name AS author_name
             FROM comments c
             INNER JOIN users u ON u.id = c.user_id
             WHERE c.task_id = :task
             ORDER BY c.created_at ASC'
        );

        $q->execute(['task' => $taskId]);
        $comments = $q->fetchAll(PDO::FETCH_ASSOC);
    }
}

$membersByTeam = [];
$projectsByTeam = [];

foreach ($teams as $team) {
    $id = (int)$team['id'];

    $q = $pdo->prepare(
        'SELECT u.id, u.name
         FROM team_members tm
         INNER JOIN users u ON u.id = tm.user_id
         WHERE tm.team_id = :team
         ORDER BY u.name'
    );

    $q->execute(['team' => $id]);
    $membersByTeam[$id] = $q->fetchAll(PDO::FETCH_ASSOC);

    $q = $pdo->prepare(
        'SELECT id, name
         FROM projects
         WHERE team_id = :team
         ORDER BY name'
    );

    $q->execute(['team' => $id]);
    $projectsByTeam[$id] = $q->fetchAll(PDO::FETCH_ASSOC);
}

$counts = [
    'todo' => 0,
    'in_progress' => 0,
    'done' => 0
];

foreach ($tasks as $task) {
    $counts[$task['status']]++;
}
?>

<!DOCTYPE html>
<html lang="<?= h($currentLanguage ?? 'en') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= t('tasks') ?> | HEXABEE</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/topbar.css">
    <link rel="stylesheet" href="assets/css/tasks.css">
 <link rel="stylesheet" href="assets/css/copyright.css">
    <script src="assets/js/script.js" defer></script>
    <script src="assets/js/tasks.js" defer></script>
</head>

<body class="tasks-body">
    <aside id="sidebar">

        <a href="index.php" id="sidebarlogo">
            <img src="assets/logo.png" id="iconLogo" alt="HEXABEE logo">
            <span>HEXABEE</span>
        </a>

        <nav id="sidebarNav">

            <a href="index.php" class="nav-item">
                <img src="buttons/home_buttons.png" class="nav-icon" alt="">
                <span><?= t('dashboard') ?></span>
            </a>

            <a href="teams.php" class="nav-item">
                <img src="buttons/members.png" class="nav-icon" alt="">
                <span><?= t('my_teams') ?></span>
            </a>

            <a href="projects.php" class="nav-item">
                <img src="buttons/projects.png" class="nav-icon" alt="">
                <span><?= t('projects') ?></span>
            </a>

            <a href="tasks.php" class="nav-item active" aria-current="page">
                <img src="buttons/tasks.png" class="nav-icon" alt="">
                <span><?= t('tasks') ?></span>
            </a>

            <a href="calendar.php" class="nav-item">
                <img src="buttons/calendar.png" class="nav-icon" alt="">
                <span><?= t('calendar') ?></span>
            </a>

            <a href="files.php" class="nav-item">
                <img src="buttons/files.png" class="nav-icon" alt="">
                <span><?= t('files') ?></span>
            </a>

            <a href="members.php" class="nav-item">
                <img src="buttons/add_members.png" class="nav-icon" alt="">
                <span><?= t('members') ?></span>
            </a>

        </nav>
    </aside>

    <!-- main content -->
    <main id="mainContent" class="tasks-main">

        <?php include __DIR__ . '/topbar.php'; ?>

        <section class="tasks-page">

            <header class="page-heading">
                <div>
                    <h1><?= t('my_tasks') ?></h1>
                </div>

                <button class="btn btn-primary" type="button" data-open-task>
                    ＋ <?= t('new_task') ?>
                </button>
            </header>

            <?php if ($error): ?>
                <div class="notice notice-error"><?= h($error) ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="notice notice-success"><?= h($success) ?></div>
            <?php endif; ?>

            <!-- task stats -->
            <section class="stats-grid" aria-label="<?= h(t('task_overview')) ?>">

                <article class="stat-card">
                    <span class="stat-label"><?= t('visible_tasks') ?></span>
                    <strong><?= count($tasks) ?></strong>
                    <span class="stat-foot"><?= t('in_your_workspace') ?></span>
                </article>

                <article class="stat-card">
                    <span class="stat-label"><?= t('todo') ?></span>
                    <strong><?= $counts['todo'] ?></strong>
                    <span class="stat-foot"><?= t('waiting_to_start') ?></span>
                </article>

                <article class="stat-card">
                    <span class="stat-label"><?= t('in_progress') ?></span>
                    <strong><?= $counts['in_progress'] ?></strong>
                    <span class="stat-foot"><?= t('currently_active') ?></span>
                </article>

                <article class="stat-card">
                    <span class="stat-label"><?= t('completed') ?></span>
                    <strong><?= $counts['done'] ?></strong>
                    <span class="stat-foot"><?= t('nice_work') ?></span>
                </article>

            </section>

            <!-- task list -->
            <section class="tasks-panel">

                <div class="panel-top">

                    <div>
                        <h2><?= t('task_list') ?></h2>
                        <p>
                            <?= count($tasks) ?> <?= t('matching') ?>
                            <?= count($tasks) === 1 ? t('task_singular') : t('task_plural') ?>
                        </p>
                    </div>

                    <form class="filters" method="get">

                        <select name="team" aria-label="<?= h(t('filter_by_team')) ?>">
                            <option value="0"><?= t('all_teams') ?></option>

                            <?php foreach ($teams as $team): ?>
                                <option
                                    value="<?= (int)$team['id'] ?>"
                                    <?= $teamFilter === (int)$team['id'] ? 'selected' : '' ?>
                                >
                                    <?= h($team['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <select name="status" aria-label="<?= h(t('filter_by_status')) ?>">
                            <option value="all"><?= t('all_statuses') ?></option>
                            <option value="todo" <?= $statusFilter === 'todo' ? 'selected' : '' ?>><?= t('todo') ?></option>
                            <option value="in_progress" <?= $statusFilter === 'in_progress' ? 'selected' : '' ?>><?= t('in_progress') ?></option>
                            <option value="done" <?= $statusFilter === 'done' ? 'selected' : '' ?>><?= t('done') ?></option>
                        </select>

                        <select name="priority" aria-label="<?= h(t('filter_by_priority')) ?>">
                            <option value="all"><?= t('all_priorities') ?></option>
                            <option value="high" <?= $priorityFilter === 'high' ? 'selected' : '' ?>><?= t('high') ?></option>
                            <option value="medium" <?= $priorityFilter === 'medium' ? 'selected' : '' ?>><?= t('medium') ?></option>
                            <option value="low" <?= $priorityFilter === 'low' ? 'selected' : '' ?>><?= t('low') ?></option>
                        </select>

                        <input type="hidden" name="view" value="<?= h($view) ?>">

                        <button class="btn btn-light" type="submit"><?= t('filter') ?></button>
                        <a class="clear-link" href="tasks.php"><?= t('clear') ?></a>

                    </form>
                </div>

                <?php if (!$tasks): ?>

                    <div class="empty-state">
                        <h3><?= t('no_tasks_found') ?></h3>
                        <p><?= t('no_tasks_description') ?></p>

                        <button class="btn btn-primary" type="button" data-open-task>
                            <?= t('create_first_task') ?>
                        </button>
                    </div>

                <?php else: ?>

                    <div class="task-table-wrap">

                        <table class="task-table">

                            <thead>
                                <tr>
                                    <th><?= t('task') ?></th>
                                    <th><?= t('team_project') ?></th>
                                    <th><?= t('assignee') ?></th>
                                    <th><?= t('priority') ?></th>
                                    <th><?= t('due_date') ?></th>
                                    <th><?= t('status') ?></th>
                                    <th></th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($tasks as $task): ?>
                                    <tr>

                                        <td class="task-title-cell">

                                            <a
                                                class="task-name"
                                                href="tasks.php?<?= h(http_build_query(array_merge($_GET, ['task' => (int)$task['id']]))) ?>"
                                            >
                                                <?= h($task['title']) ?>
                                            </a>

                                            <span class="task-subline">
                                                <?= h($task['creator_name'] ?? t('unknown')) ?>
                                                ·
                                                <a href="tasks.php?<?= h(http_build_query(array_merge($_GET, ['task' => (int)$task['id']]))) ?>">
                                                    <?= (int)$task['comment_count'] ?> <?= t('comments') ?>
                                                </a>
                                            </span>

                                        </td>

                                        <td>
                                            <span class="team-name"><?= h($task['team_name']) ?></span>
                                            <span class="task-subline">
                                                <?= h($task['project_name'] ?: t('no_project')) ?>
                                            </span>
                                        </td>

                                        <td><?= h($task['assignee_name'] ?: t('unassigned')) ?></td>

                                        <td>
                                            <span class="priority priority-<?= h($task['priority']) ?>">
                                                <?= h(t($task['priority'])) ?>
                                            </span>
                                        </td>

                                        <td class="<?= !empty($task['due_date']) && $task['due_date'] < date('Y-m-d') && $task['status'] !== 'done' ? 'overdue' : '' ?>">
                                            <?= $task['due_date']
                                                ? h(date($dateFormat, strtotime($task['due_date'])))
                                                : '—'
                                            ?>
                                        </td>

                                        <td>
                                            <form method="post" class="inline-status">
                                                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                                                <input type="hidden" name="action" value="quick_status">
                                                <input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>">

                                                <select
                                                    name="status"
                                                    class="status-select status-<?= h($task['status']) ?>"
                                                    aria-label="<?= h(t('change_status')) ?>"
                                                    data-auto-submit
                                                >
                                                    <option value="todo" <?= $task['status'] === 'todo' ? 'selected' : '' ?>><?= t('todo') ?></option>
                                                    <option value="in_progress" <?= $task['status'] === 'in_progress' ? 'selected' : '' ?>><?= t('in_progress') ?></option>
                                                    <option value="done" <?= $task['status'] === 'done' ? 'selected' : '' ?>><?= t('done') ?></option>
                                                </select>
                                            </form>
                                        </td>

                                        <td>
                                            <a
                                                class="more-link"
                                                href="tasks.php?<?= h(http_build_query(array_merge($_GET, ['task' => (int)$task['id']]))) ?>"
                                                aria-label="<?= h(t('open_task')) ?>"
                                            >
                                                •••
                                            </a>
                                        </td>

                                    </tr>
                                <?php endforeach; ?>

                            </tbody>

                        </table>
                    </div>

                <?php endif; ?>

            </section>

        </section>
    </main>

    <!-- task mdoal -->
    <div class="modal-backdrop" data-task-modal>

        <section class="modal" role="dialog" aria-modal="true" aria-labelledby="task-modal-title">

            <button class="modal-close" type="button" data-close-task aria-label="<?= h(t('close')) ?>">×</button>

            <span class="eyebrow"><?= t('task_details') ?></span>
            <h2 id="task-modal-title"><?= t('create_a_task') ?></h2>

            <?php if (!$teams): ?>

                <p class="muted"><?= t('need_team_to_create_task') ?></p>

            <?php else: ?>

                <form method="post" class="task-form">

                    <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                    <input type="hidden" name="action" value="save_task">

                    <label>
                        <?= t('task_name') ?>
                        <input
                            name="title"
                            maxlength="190"
                            required
                            placeholder="<?= h(t('task_title_placeholder')) ?>"
                        >
                    </label>

                    <label>
                        <?= t('description') ?>
                        <textarea
                            name="description"
                            rows="3"
                            placeholder="<?= h(t('task_description_placeholder')) ?>"
                        ></textarea>
                    </label>

                    <div class="form-grid">

                        <label>
                            <?= t('team') ?>
                            <select name="team_id" required data-team-select>
                                <option value=""><?= t('choose_team') ?></option>

                                <?php foreach ($teams as $team): ?>
                                    <option value="<?= (int)$team['id'] ?>">
                                        <?= h($team['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>

                        <label>
                            <?= t('project') ?>
                            <select name="project_id" data-project-select>
                                <option value="0"><?= t('no_project') ?></option>
                            </select>
                        </label>

                        <label>
                            <?= t('assignee') ?>
                            <select name="assigned_to" data-assignee-select>
                                <option value="0"><?= t('unassigned') ?></option>
                            </select>
                        </label>

                     <label class="task-date-label">
                        <?= t('due_date') ?>
                        <div class="date-picker task-date-picker">
                            <input type="hidden" name="due_date" id="taskDueDate">

                            <button type="button" class="date-picker-button" id="taskDateButton">
                                <span id="taskSelectedDate"><?= t('select_date') ?></span>
                                <span class="date-picker-icon"><img src="buttons/calendar.png" alt="<?= h(t('calendar')) ?>"></span>
                            </button>

                            <div class="date-picker-popup" id="taskDatePopup">
                                <div class="date-picker-header">
                                    <button type="button" id="taskPreviousMonth">‹</button>
                                    <h3 id="taskDateMonth"></h3>
                                    <button type="button" id="taskNextMonth">›</button>
                                </div>

                                <div class="date-picker-weekdays">
                                    <span><?= t('mon') ?></span>
                                    <span><?= t('tue') ?></span>
                                    <span><?= t('wed') ?></span>
                                    <span><?= t('thu') ?></span>
                                    <span><?= t('fri') ?></span>
                                    <span><?= t('sat') ?></span>
                                    <span><?= t('sun') ?></span>
                                </div>

                                <div class="date-picker-days" id="taskDateDays"></div>

                                <div class="date-picker-footer">
                                    <button type="button" id="taskClearDate"><?= t('clear') ?></button>
                                    <button type="button" id="taskTodayDate"><?= t('today') ?></button>
                                </div>
                            </div>
                        </div>
                    </label>

                        <label>
                            <?= t('priority') ?>
                            <select name="priority">
                                <option value="low"><?= t('low') ?></option>
                                <option value="medium" selected><?= t('medium') ?></option>
                                <option value="high"><?= t('high') ?></option>
                            </select>
                        </label>

                        <label>
                            <?= t('status') ?>
                            <select name="status">
                                <option value="todo"><?= t('todo') ?></option>
                                <option value="in_progress"><?= t('in_progress') ?></option>
                                <option value="done"><?= t('done') ?></option>
                            </select>
                        </label>

                    </div>

                    <button class="btn btn-primary btn-full" type="submit">
                        <?= t('create_task') ?>
                    </button>

                </form>

            <?php endif; ?>

        </section>
    </div>

    <!-- task detail and comments -->
    <?php if ($selectedTask): ?>

        <div class="modal-backdrop is-open" data-detail-modal>

            <section class="modal detail-modal" role="dialog" aria-modal="true" aria-labelledby="detail-title">

                <a class="modal-close modal-close-link" href="tasks.php" aria-label="<?= h(t('close')) ?>">×</a>

                <span class="eyebrow">
                    <?= h($selectedTask['team_name']) ?>
                    <?= $selectedTask['project_name'] ? ' / ' . h($selectedTask['project_name']) : '' ?>
                </span>

                <h2 id="detail-title"><?= h($selectedTask['title']) ?></h2>

                <p class="detail-description">
                    <?= nl2br(h($selectedTask['description'] ?: t('no_description_provided'))) ?>
                </p>

                <div class="detail-meta">

                    <span class="priority priority-<?= h($selectedTask['priority']) ?>">
                        <?= h(t($selectedTask['priority'])) ?> <?= t('priority_suffix') ?>
                    </span>

                    <span class="status-label">
                        <?= h(t($selectedTask['status'])) ?>
                    </span>

                    <span>
                        <?= t('due') ?>
                        <?= $selectedTask['due_date']
                            ? h(date($dateFormat, strtotime($selectedTask['due_date'])))
                            : t('no_date')
                        ?>
                    </span>

                    <span>
                        <?= t('assigned_to') ?>
                        <?= h($selectedTask['assignee_name'] ?: t('nobody')) ?>
                    </span>

                </div>

                <div class="comments-section">

                    <h3>
                        <?= t('discussion') ?>
                        <span><?= count($comments) ?></span>
                    </h3>

                    <?php if (!$comments): ?>
                        <p class="muted"><?= t('no_comments_yet') ?></p>
                    <?php endif; ?>

                    <div class="comment-list">

                        <?php foreach ($comments as $comment): ?>

                            <article class="comment">

                                <div class="comment-avatar">
                                    <?= h(mb_strtoupper(mb_substr($comment['author_name'], 0, 1))) ?>
                                </div>

                                <div>

                                    <div class="comment-head">
                                        <strong><?= h($comment['author_name']) ?></strong>

                                        <time>
                                            <?= h(date($commentFormat, strtotime($comment['created_at']))) ?>
                                        </time>
                                    </div>

                                    <p><?= nl2br(h($comment['body'])) ?></p>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                    <form method="post" class="comment-form">

                        <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                        <input type="hidden" name="action" value="add_comment">
                        <input type="hidden" name="task_id" value="<?= (int)$selectedTask['id'] ?>">

                        <textarea
                            name="body"
                            rows="3"
                            maxlength="5000"
                            required
                            placeholder="<?= h(t('write_comment_placeholder')) ?>"
                        ></textarea>

                        <button class="btn btn-primary" type="submit">
                            <?= t('send_comment') ?>
                        </button>

                    </form>

                </div>

                <?php if ((int)$selectedTask['created_by'] === $userId): ?>

                    <form method="post" class="delete-task-form" data-confirm-delete>

                        <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                        <input type="hidden" name="action" value="delete_task">
                        <input type="hidden" name="task_id" value="<?= (int)$selectedTask['id'] ?>">

                        <button class="delete-link" type="submit">
                            <?= t('delete_task') ?>
                        </button>

                    </form>

                <?php endif; ?>

            </section>

        </div>

    <?php endif; ?>

    <script>
        window.HEXABEE_TASK_DATA = <?= json_encode(
            [
                'members' => $membersByTeam,
                'projects' => $projectsByTeam,
                'i18n' => [
                    'no_project'     => t('no_project'),
                    'unassigned'     => t('unassigned'),
                    'select_date'    => t('select_date'),
                    'delete_confirm' => t('task_delete_confirm'),
                    'months'         => explode(',', t('month_names')),
                ],
            ],
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
        ) ?>;
    </script>
<?php include __DIR__ . "/includes/cookie_banner.php"; 
include __DIR__ . "/copyright.php"; ?>
</body>
</html>
