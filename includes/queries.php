<?php

/*
 * Všetky dotazy na databázu tim_projekt_hexabee2 na jednom mieste.
 * Stránky volajú tieto funkcie a neobsahujú vlastné SQL.
 *
 * Pravidlá, ktoré databáza (dump) sama nevynucuje, kontroluje tento súbor:
 *  - používateľ vidí a mení len veci tímov, ktorých je členom,
 *  - projekt aj riešiteľ úlohy musia patriť do tímu úlohy,
 *  - tvorca tímu sa pridá do team_members ako 'owner' (v jednej transakcii),
 *  - každá zmena sa zapíše do activity_log.
 */

require_once __DIR__ . '/database.php';

const TASK_STATUSES   = ['todo', 'in_progress', 'done'];
const TASK_PRIORITIES = ['low', 'medium', 'high'];

/* ---------- členstvo v tímoch ---------- */

/** Rola používateľa v tíme ('owner' / 'member') alebo null, ak v tíme nie je. */
function team_role(int $userId, int $teamId): ?string
{
    $st = db()->prepare('SELECT role FROM team_members WHERE team_id = ? AND user_id = ?');
    $st->execute([$teamId, $userId]);
    $role = $st->fetchColumn();

    return $role === false ? null : $role;
}

/** Tímy používateľa: id, name, description, invite_code, created_at, role (jeho rola v tíme), members. */
function user_teams(int $userId): array
{
    $st = db()->prepare(
        'SELECT t.id, t.name, t.description, t.invite_code, t.created_at, m.role,
                (SELECT COUNT(*) FROM team_members x WHERE x.team_id = t.id) AS members
           FROM teams t
           JOIN team_members m ON m.team_id = t.id
          WHERE m.user_id = ?
          ORDER BY t.name'
    );
    $st->execute([$userId]);

    return $st->fetchAll();
}

/** Členovia tímu: id, name, email, role (v tíme), joined_at. */
function team_members(int $teamId): array
{
    $st = db()->prepare(
        'SELECT u.id, u.name, u.email, m.role, m.joined_at
           FROM team_members m
           JOIN users u ON u.id = m.user_id
          WHERE m.team_id = ?
          ORDER BY m.role = "owner" DESC, u.name'
    );
    $st->execute([$teamId]);

    return $st->fetchAll();
}

/** Zapíše udalosť do activity_log (zdroj pre Recent Activity, webhooky a notifikácie). */
function log_activity(int $teamId, int $userId, string $action, string $entityType, int $entityId, string $message): void
{
    $st = db()->prepare(
        'INSERT INTO activity_log (team_id, user_id, action, entity_type, entity_id, message)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $st->execute([$teamId, $userId, $action, $entityType, $entityId, mb_substr($message, 0, 255)]);
}

/** Posledná aktivita v tímoch používateľa. */
function recent_activity(int $userId, int $limit = 8): array
{
    $st = db()->prepare(
        'SELECT a.id, a.team_id, a.action, a.message, a.created_at, u.name AS user_name, t.name AS team_name
           FROM activity_log a
           JOIN team_members m ON m.team_id = a.team_id AND m.user_id = ?
           JOIN users u ON u.id = a.user_id
           JOIN teams t ON t.id = a.team_id
          ORDER BY a.created_at DESC, a.id DESC
          LIMIT ?'
    );
    $st->bindValue(1, $userId, PDO::PARAM_INT);
    $st->bindValue(2, $limit, PDO::PARAM_INT);
    $st->execute();

    return $st->fetchAll();
}

/* ---------- tímy ---------- */

/**
 * Vytvorí tím a jeho tvorcu pridá ako 'owner'. Vráti id tímu.
 * Všetko v jednej transakcii: buď vznikne tím aj člen, alebo nič.
 */
function create_team(int $userId, string $name, string $description): int
{
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $teamId = 0;

        for ($attempt = 0; $attempt < 5 && $teamId === 0; $attempt++) {
            $code = strtoupper(bin2hex(random_bytes(4)));   // 8 znakov, napr. 9F3A01BC

            try {
                $st = $pdo->prepare(
                    'INSERT INTO teams (name, description, invite_code, created_by) VALUES (?, ?, ?, ?)'
                );
                $st->execute([$name, $description !== '' ? $description : null, $code, $userId]);
                $teamId = (int) $pdo->lastInsertId();
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? 0) !== 1062) {     // iné ako duplicitný invite_code
                    throw $e;
                }
            }
        }

        if ($teamId === 0) {
            throw new RuntimeException('Could not generate a unique invite code.');
        }

        $pdo->prepare('INSERT INTO team_members (team_id, user_id, role) VALUES (?, ?, "owner")')
            ->execute([$teamId, $userId]);

        log_activity($teamId, $userId, 'team_created', 'team', $teamId, 'Team "' . $name . '" was created');

        $pdo->commit();

        return $teamId;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Pripojí používateľa k tímu podľa invite kódu. Vráti id tímu alebo null (neplatný kód). */
function join_team(int $userId, string $code): ?int
{
    $code = strtoupper(trim($code));

    if (!preg_match('/^[A-Z0-9]{8}$/', $code)) {
        return null;
    }

    $st = db()->prepare('SELECT id, name FROM teams WHERE invite_code = ?');
    $st->execute([$code]);
    $team = $st->fetch();

    if (!$team) {
        return null;
    }

    $teamId = (int) $team['id'];

    if (team_role($userId, $teamId) === null) {
        db()->prepare('INSERT INTO team_members (team_id, user_id, role) VALUES (?, ?, "member")')
            ->execute([$teamId, $userId]);

        log_activity($teamId, $userId, 'member_joined', 'team', $teamId, 'A new member joined the team');
    }

    return $teamId;
}

/* ---------- projekty ---------- */

/** Projekty tímov používateľa s počtom úloh a progresom (z hotových úloh). */
function user_projects(int $userId, ?int $teamId = null): array
{
    $sql = 'SELECT p.id, p.team_id, p.name, p.description, p.status, p.created_at, t.name AS team_name,
                   COUNT(k.id) AS total_tasks,
                   COALESCE(SUM(k.status = "done"), 0) AS done_tasks
              FROM projects p
              JOIN team_members m ON m.team_id = p.team_id AND m.user_id = ?
              JOIN teams t ON t.id = p.team_id
              LEFT JOIN tasks k ON k.project_id = p.id';
    $params = [$userId];

    if ($teamId !== null) {
        $sql .= ' WHERE p.team_id = ?';
        $params[] = $teamId;
    }

    $sql .= ' GROUP BY p.id, p.team_id, p.name, p.description, p.status, p.created_at, t.name
              ORDER BY p.created_at DESC, p.id DESC';

    $st = db()->prepare($sql);
    $st->execute($params);

    $themes = ['portfolio', 'orbit', 'school', 'smartlab'];   // farby kariet v CSS

    return array_map(function (array $p) use ($themes): array {
        $total = (int) $p['total_tasks'];
        $done  = (int) $p['done_tasks'];

        $p['total_tasks'] = $total;
        $p['done_tasks']  = $done;
        $p['progress']    = $total > 0 ? (int) round(100 * $done / $total) : ($p['status'] === 'completed' ? 100 : 0);
        $p['theme']       = $themes[(int) $p['id'] % count($themes)];

        return $p;
    }, $st->fetchAll());
}

/** Vytvorí projekt v tíme (kto volá, musí byť člen - kontroluje stránka cez team_role). */
function create_project(int $userId, int $teamId, string $name, string $description): int
{
    $st = db()->prepare(
        'INSERT INTO projects (team_id, name, description, created_by) VALUES (?, ?, ?, ?)'
    );
    $st->execute([$teamId, $name, $description !== '' ? $description : null, $userId]);
    $projectId = (int) db()->lastInsertId();

    log_activity($teamId, $userId, 'project_created', 'project', $projectId, 'Project "' . $name . '" was created');

    return $projectId;
}

/** Zmení stav projektu ('ongoing' / 'completed'). false = projekt neexistuje alebo používateľ nie je člen. */
function set_project_status(int $userId, int $projectId, string $status): bool
{
    if (!in_array($status, ['ongoing', 'completed'], true)) {
        return false;
    }

    $st = db()->prepare(
        'UPDATE projects p
           JOIN team_members m ON m.team_id = p.team_id AND m.user_id = ?
            SET p.status = ?
          WHERE p.id = ?'
    );
    $st->execute([$userId, $status, $projectId]);

    return $st->rowCount() > 0 || project_status_is($userId, $projectId, $status);
}

function project_status_is(int $userId, int $projectId, string $status): bool
{
    $st = db()->prepare(
        'SELECT 1 FROM projects p
           JOIN team_members m ON m.team_id = p.team_id AND m.user_id = ?
          WHERE p.id = ? AND p.status = ?'
    );
    $st->execute([$userId, $projectId, $status]);

    return (bool) $st->fetchColumn();
}

/* ---------- úlohy (Kanban) ---------- */

/**
 * Úlohy tímu rozdelené do stĺpcov: ['todo' => [...], 'in_progress' => [...], 'done' => [...]].
 * Každá úloha má meno riešiteľa, projekt a progres z podúloh (subtasks_total/done, progress_pct).
 */
function tasks_board(int $teamId, ?int $projectId = null): array
{
    $sql = 'SELECT t.id, t.title, t.status, t.priority, t.due_date, t.project_id, t.assigned_to,
                   u.name AS assignee_name, p.name AS project_name,
                   pr.subtasks_total, pr.subtasks_done, pr.progress_pct
              FROM tasks t
              JOIN v_task_progress pr ON pr.task_id = t.id
              LEFT JOIN users u    ON u.id = t.assigned_to
              LEFT JOIN projects p ON p.id = t.project_id
             WHERE t.team_id = ?';
    $params = [$teamId];

    if ($projectId !== null) {
        $sql .= ' AND t.project_id = ?';
        $params[] = $projectId;
    }

    $st = db()->prepare($sql . ' ORDER BY t.position, t.id');
    $st->execute($params);

    $board = ['todo' => [], 'in_progress' => [], 'done' => []];

    foreach ($st->fetchAll() as $task) {
        $board[$task['status']][] = $task;
    }

    return $board;
}

/** Projekty jedného tímu (do výberu pri novej úlohe). */
function team_projects(int $teamId): array
{
    $st = db()->prepare('SELECT id, name FROM projects WHERE team_id = ? ORDER BY name');
    $st->execute([$teamId]);

    return $st->fetchAll();
}

/**
 * Vytvorí úlohu. Vyhodí InvalidArgumentException, ak:
 *  - projekt nepatrí do tímu úlohy,
 *  - riešiteľ nie je členom tímu,
 *  - termín alebo priorita sú neplatné.
 */
function create_task(
    int $userId,
    int $teamId,
    string $title,
    ?int $projectId,
    ?int $assignedTo,
    ?string $dueDate,
    string $priority
): int {
    if (!in_array($priority, TASK_PRIORITIES, true)) {
        throw new InvalidArgumentException('priority');
    }

    if ($dueDate !== null) {
        $d = DateTime::createFromFormat('!Y-m-d', $dueDate);
        if ($d === false || $d->format('Y-m-d') !== $dueDate) {
            throw new InvalidArgumentException('due_date');
        }
    }

    if ($projectId !== null) {
        $st = db()->prepare('SELECT 1 FROM projects WHERE id = ? AND team_id = ?');
        $st->execute([$projectId, $teamId]);
        if (!$st->fetchColumn()) {
            throw new InvalidArgumentException('project');     // projekt iného tímu
        }
    }

    if ($assignedTo !== null && team_role($assignedTo, $teamId) === null) {
        throw new InvalidArgumentException('assignee');        // riešiteľ nie je v tíme
    }

    $st = db()->prepare('SELECT COALESCE(MAX(position), 0) + 1 FROM tasks WHERE team_id = ? AND status = "todo"');
    $st->execute([$teamId]);
    $position = (int) $st->fetchColumn();

    $st = db()->prepare(
        'INSERT INTO tasks (team_id, project_id, title, priority, position, assigned_to, created_by, due_date)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $st->execute([$teamId, $projectId, $title, $priority, $position, $assignedTo, $userId, $dueDate]);
    $taskId = (int) db()->lastInsertId();

    log_activity($teamId, $userId, 'task_created', 'task', $taskId, 'Task "' . $title . '" was created');

    return $taskId;
}

/**
 * Presunie úlohu do iného stĺpca. false = úloha neexistuje alebo používateľ nie je v jej tíme.
 * Pri 'done' nastaví completed_at a zapíše 'task_completed' (spúšťa webhook "X dokončil úlohu").
 */
function move_task(int $userId, int $taskId, string $status): bool
{
    if (!in_array($status, TASK_STATUSES, true)) {
        return false;
    }

    $st = db()->prepare('SELECT team_id, title, status FROM tasks WHERE id = ?');
    $st->execute([$taskId]);
    $task = $st->fetch();

    if (!$task || team_role($userId, (int) $task['team_id']) === null) {
        return false;
    }

    if ($task['status'] === $status) {
        return true;
    }

    $teamId = (int) $task['team_id'];

    $st = db()->prepare('SELECT COALESCE(MAX(position), 0) + 1 FROM tasks WHERE team_id = ? AND status = ?');
    $st->execute([$teamId, $status]);
    $position = (int) $st->fetchColumn();

    $st = db()->prepare(
        'UPDATE tasks SET status = ?, position = ?, completed_at = ' . ($status === 'done' ? 'NOW()' : 'NULL') . ' WHERE id = ?'
    );
    $st->execute([$status, $position, $taskId]);

    $user = db()->prepare('SELECT name FROM users WHERE id = ?');
    $user->execute([$userId]);
    $who = (string) $user->fetchColumn();

    if ($status === 'done') {
        log_activity($teamId, $userId, 'task_completed', 'task', $taskId, $who . ' completed task "' . $task['title'] . '"');
    } else {
        log_activity($teamId, $userId, 'task_moved', 'task', $taskId, $who . ' moved task "' . $task['title'] . '" to ' . $status);
    }

    return true;
}

/* ---------- kalendár: udalosti a termíny projektov ---------- */

/**
 * Udalosti (events) a termíny projektov (deadlines) tímov používateľa v rozsahu dní.
 * Každá položka: kind ('event'|'deadline'), id, title, date (Y-m-d), team_id, team_name, done.
 */
function calendar_items(int $userId, string $fromDate, string $toDate): array
{
    $items = [];

    $st = db()->prepare(
        'SELECT e.id, e.title, e.starts_at, e.team_id, t.name AS team_name
           FROM events e
           JOIN team_members m ON m.team_id = e.team_id AND m.user_id = ?
           JOIN teams t ON t.id = e.team_id
          WHERE e.starts_at >= ? AND e.starts_at < DATE_ADD(?, INTERVAL 1 DAY)
          ORDER BY e.starts_at, e.id'
    );
    $st->execute([$userId, $fromDate, $toDate]);

    foreach ($st->fetchAll() as $row) {
        $items[] = [
            'kind' => 'event', 'id' => (int) $row['id'], 'title' => $row['title'],
            'date' => substr($row['starts_at'], 0, 10), 'team_id' => (int) $row['team_id'],
            'team_name' => $row['team_name'], 'done' => false,
        ];
    }

    $st = db()->prepare(
        'SELECT d.id, d.title, d.deadline_date, d.status, p.team_id, t.name AS team_name
           FROM deadlines d
           JOIN projects p ON p.id = d.project_id
           JOIN team_members m ON m.team_id = p.team_id AND m.user_id = ?
           JOIN teams t ON t.id = p.team_id
          WHERE d.deadline_date BETWEEN ? AND ?
          ORDER BY d.deadline_date, d.id'
    );
    $st->execute([$userId, $fromDate, $toDate]);

    foreach ($st->fetchAll() as $row) {
        $items[] = [
            'kind' => 'deadline', 'id' => (int) $row['id'], 'title' => $row['title'],
            'date' => $row['deadline_date'], 'team_id' => (int) $row['team_id'],
            'team_name' => $row['team_name'], 'done' => $row['status'] === 'completed',
        ];
    }

    usort($items, fn(array $a, array $b): int => [$a['date'], $a['id']] <=> [$b['date'], $b['id']]);

    return $items;
}

/** Najbližšie udalosti a nesplnené termíny od dátumu $fromDate (dashboard). */
function upcoming_items(int $userId, string $fromDate, int $limit = 4): array
{
    $to = (new DateTime($fromDate))->modify('+365 days')->format('Y-m-d');

    $items = array_filter(
        calendar_items($userId, $fromDate, $to),
        fn(array $item): bool => !$item['done']
    );

    return array_slice(array_values($items), 0, $limit);
}

/** Vytvorí udalosť (stránka overí členstvo v tíme). */
function create_event(int $userId, int $teamId, string $title, string $date): int
{
    $st = db()->prepare(
        'INSERT INTO events (team_id, title, starts_at, created_by) VALUES (?, ?, ?, ?)'
    );
    $st->execute([$teamId, $title, $date . ' 00:00:00', $userId]);
    $eventId = (int) db()->lastInsertId();

    log_activity($teamId, $userId, 'event_created', 'event', $eventId, 'Event "' . $title . '" was added');

    return $eventId;
}

/** Vytvorí termín projektu. false = projekt neexistuje alebo používateľ nie je členom jeho tímu. */
function create_deadline(int $userId, int $projectId, string $title, string $date): bool
{
    $st = db()->prepare('SELECT team_id FROM projects WHERE id = ?');
    $st->execute([$projectId]);
    $teamId = $st->fetchColumn();

    if ($teamId === false || team_role($userId, (int) $teamId) === null) {
        return false;
    }

    db()->prepare('INSERT INTO deadlines (project_id, title, deadline_date) VALUES (?, ?, ?)')
        ->execute([$projectId, $title, $date]);

    return true;
}

/**
 * Zmaže udalosť alebo termín. Udalosť môže zmazať jej tvorca alebo owner tímu,
 * termín ktorýkoľvek člen tímu projektu.
 */
function delete_calendar_item(int $userId, string $kind, int $id): bool
{
    if ($kind === 'event') {
        $st = db()->prepare('SELECT team_id, created_by FROM events WHERE id = ?');
        $st->execute([$id]);
        $event = $st->fetch();

        if (!$event) {
            return false;
        }

        $role = team_role($userId, (int) $event['team_id']);

        if ($role === null || ((int) $event['created_by'] !== $userId && $role !== 'owner')) {
            return false;
        }

        db()->prepare('DELETE FROM events WHERE id = ?')->execute([$id]);

        return true;
    }

    if ($kind === 'deadline') {
        $st = db()->prepare(
            'SELECT p.team_id FROM deadlines d JOIN projects p ON p.id = d.project_id WHERE d.id = ?'
        );
        $st->execute([$id]);
        $teamId = $st->fetchColumn();

        if ($teamId === false || team_role($userId, (int) $teamId) === null) {
            return false;
        }

        db()->prepare('DELETE FROM deadlines WHERE id = ?')->execute([$id]);

        return true;
    }

    return false;
}

/* ---------- dashboard, súbory, vyhľadávanie ---------- */

/**
 * Čísla do kariet na dashboarde:
 *  teams             = v koľkých tímoch je používateľ
 *  active_projects   = nedokončené projekty jeho tímov
 *  tasks_in_progress = JEHO úlohy v stave in_progress
 */
function dashboard_counts(int $userId): array
{
    $st = db()->prepare(
        'SELECT
           (SELECT COUNT(*) FROM team_members WHERE user_id = ?) AS teams,
           (SELECT COUNT(*) FROM projects p
              JOIN team_members m ON m.team_id = p.team_id AND m.user_id = ?
             WHERE p.status = "ongoing") AS active_projects,
           (SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND status = "in_progress") AS tasks_in_progress'
    );
    $st->execute([$userId, $userId, $userId]);

    return array_map('intval', $st->fetch());
}

/** Súbory tímov používateľa (zoznam záznamov z tabuľky files). */
function user_files(int $userId): array
{
    $st = db()->prepare(
        'SELECT f.id, f.filename, f.size_bytes, f.created_at, t.name AS team_name,
                p.name AS project_name, k.title AS task_title, u.name AS uploader
           FROM files f
           JOIN team_members m ON m.team_id = f.team_id AND m.user_id = ?
           JOIN teams t ON t.id = f.team_id
           JOIN users u ON u.id = f.uploaded_by
           LEFT JOIN projects p ON p.id = f.project_id
           LEFT JOIN tasks k ON k.id = f.task_id
          ORDER BY f.created_at DESC, f.id DESC'
    );
    $st->execute([$userId]);

    return $st->fetchAll();
}

/** Hľadanie v tímoch, projektoch a úlohách tímov používateľa. */
function search_all(int $userId, string $query, int $limit = 20): array
{
    $like = '%' . addcslashes($query, '%_\\') . '%';

    $queries = [
        'teams' => 'SELECT t.id, t.name, t.description AS detail
                      FROM teams t JOIN team_members m ON m.team_id = t.id AND m.user_id = ?
                     WHERE t.name LIKE ? OR t.description LIKE ?
                     ORDER BY t.name LIMIT ?',
        'projects' => 'SELECT p.id, p.name, p.description AS detail, p.team_id
                         FROM projects p JOIN team_members m ON m.team_id = p.team_id AND m.user_id = ?
                        WHERE p.name LIKE ? OR p.description LIKE ?
                        ORDER BY p.name LIMIT ?',
        'tasks' => 'SELECT k.id, k.title AS name, k.status AS detail, k.team_id
                      FROM tasks k JOIN team_members m ON m.team_id = k.team_id AND m.user_id = ?
                     WHERE k.title LIKE ? OR k.description LIKE ?
                     ORDER BY k.title LIMIT ?',
    ];

    $results = [];

    foreach ($queries as $key => $sql) {
        $st = db()->prepare($sql);
        $st->bindValue(1, $userId, PDO::PARAM_INT);
        $st->bindValue(2, $like);
        $st->bindValue(3, $like);
        $st->bindValue(4, $limit, PDO::PARAM_INT);
        $st->execute();
        $results[$key] = $st->fetchAll();
    }

    return $results;
}
