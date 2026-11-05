-- Hexabee: testovacie data (spusti PO schema.sql)
-- Vsetci pouzivatelia maju heslo: test1234
USE hexabee;

-- ---------- POUZIVATELIA ----------
INSERT INTO users (id, name, email, password_hash, role) VALUES
(1, 'Lea',       'lea@test.sk',       '$2y$10$DDQ413N0B/Z6oZREB/FVBuloX7gCxA.215m/nxEzeYWyIoYEO8Mni', 'student'),
(2, 'Tomas',     'tomas@test.sk',     '$2y$10$DDQ413N0B/Z6oZREB/FVBuloX7gCxA.215m/nxEzeYWyIoYEO8Mni', 'student'),
(3, 'Alex',      'alex@test.sk',      '$2y$10$DDQ413N0B/Z6oZREB/FVBuloX7gCxA.215m/nxEzeYWyIoYEO8Mni', 'student'),
(4, 'Oleksandr', 'oleksandr@test.sk', '$2y$10$DDQ413N0B/Z6oZREB/FVBuloX7gCxA.215m/nxEzeYWyIoYEO8Mni', 'student'),
(5, 'Jozef',     'jozef@test.sk',     '$2y$10$DDQ413N0B/Z6oZREB/FVBuloX7gCxA.215m/nxEzeYWyIoYEO8Mni', 'student'),
(6, 'Ucitel',    'ucitel@test.sk',    '$2y$10$DDQ413N0B/Z6oZREB/FVBuloX7gCxA.215m/nxEzeYWyIoYEO8Mni', 'teacher');

-- ---------- TIMY ----------
INSERT INTO teams (id, name, description, invite_code, created_by) VALUES
(1, 'Hexabee',        'Hlavny tim pre univerzitny projekt. Vyvoj platformy Hexabee.', 'HEXA0001', 1),
(2, 'ORBIT Team',     'Vedlajsi tim - astronomicka vzdelavacia aplikacia.',           'ORBT0002', 3),
(3, 'School Project', 'Projekt databazoveho systemu.',                                'SCHL0003', 2);

INSERT INTO team_members (team_id, user_id, role) VALUES
(1, 1, 'owner'), (1, 2, 'member'), (1, 3, 'member'), (1, 4, 'member'),
(2, 3, 'owner'), (2, 1, 'member'), (2, 5, 'member'),
(3, 2, 'owner'), (3, 1, 'member'), (3, 4, 'member');

-- ---------- PROJEKTY ----------
INSERT INTO projects (id, team_id, name, description, status, created_by) VALUES
(1, 1, 'Portfolio',      'Osobna webstranka',          'ongoing',   1),
(2, 2, 'ORBIT App',      'Vzdelavacia aplikacia',      'ongoing',   3),
(3, 3, 'School Project', 'Databazovy system',          'ongoing',   2),
(4, 1, 'Team Project',   'Platforma Hexabee',          'ongoing',   1),
(5, 1, 'SmartLab',       'Webova aplikacia',           'completed', 1);

-- ---------- ULOHY ----------
-- (position urcuje poradie v stlpci)
INSERT INTO tasks (id, team_id, project_id, title, status, position, assigned_to, created_by, due_date, completed_at) VALUES
(1,  1, 1, 'Design landing page',       'todo',        1, 1, 1, '2026-10-21', NULL),
(2,  3, 3, 'Create database schema',    'todo',        2, 2, 2, '2026-10-23', NULL),
(3,  2, 2, 'Fix navigation bar',        'todo',        3, 3, 3, '2026-10-24', NULL),
(4,  1, 4, 'Write documentation',       'todo',        4, 4, 1, '2026-10-28', NULL),
(5,  1, 1, 'UI components',             'in_progress', 1, 1, 1, '2026-11-02', NULL),
(6,  3, 3, 'Backend connection',        'in_progress', 2, 2, 2, '2026-11-02', NULL),
(7,  1, 5, 'User authentication',       'in_progress', 3, 4, 1, '2026-11-10', NULL),
(8,  1, 4, 'Kanban board',              'in_progress', 4, 2, 1, '2026-11-12', NULL),
(9,  1, 1, 'Logo design',               'done',        1, 1, 1, '2026-10-15', '2026-10-14 15:30:00'),
(10, 3, 3, 'Initial database setup',    'done',        2, 2, 2, '2026-10-16', '2026-10-16 10:00:00'),
(11, 1, 4, 'Project proposal',          'done',        3, 3, 1, '2026-10-10', '2026-10-09 18:20:00');

-- ---------- PODULOHY (progres: 50 %, 70 %, 30 %) ----------
-- Task 5: 4 z 8 hotovych = 50 %
INSERT INTO subtasks (task_id, title, is_done) VALUES
(5, 'Button',  1), (5, 'Input',   1), (5, 'Card',    1), (5, 'Modal',   1),
(5, 'Tabs',    0), (5, 'Dropdown',0), (5, 'Tooltip', 0), (5, 'Toast',   0);
-- Task 6: 7 z 10 = 70 %
INSERT INTO subtasks (task_id, title, is_done) VALUES
(6, 'Pripojenie PDO', 1), (6, 'Login endpoint', 1), (6, 'Teams endpoint', 1),
(6, 'Tasks endpoint', 1), (6, 'Move task',      1), (6, 'Comments',       1),
(6, 'Activity log',   1), (6, 'Webhooky',       0), (6, 'WebSocket',      0),
(6, 'Testy',          0);
-- Task 7: 3 z 10 = 30 %
INSERT INTO subtasks (task_id, title, is_done) VALUES
(7, 'Registracia', 1), (7, 'Login', 1), (7, 'Session', 1),
(7, 'Logout', 0), (7, 'Zabudnute heslo', 0), (7, 'Google', 0),
(7, 'GitHub', 0), (7, 'Roly', 0), (7, 'Validacia', 0), (7, 'Testy', 0);

-- ---------- KOMENTARE ----------
INSERT INTO comments (task_id, user_id, body) VALUES
(2, 4, 'Treba doplnit vztahy medzi tabulkami.'),
(5, 3, 'Komponenty su pripravene vo Figme.');

-- ---------- KALENDAR ----------
INSERT INTO events (team_id, project_id, title, location, starts_at, ends_at, created_by) VALUES
(1, NULL, 'Team meeting',           'Online', '2026-11-09 09:00:00', '2026-11-09 10:00:00', 1),
(1, 1,    'Work on UI mockups',     NULL,     '2026-11-09 11:00:00', '2026-11-09 13:00:00', 1),
(3, 3,    'Database discussion',    'Skola',  '2026-11-09 14:00:00', '2026-11-09 15:00:00', 2),
(1, 4,    'Final presentation',     'Skola',  '2026-12-15 10:00:00', '2026-12-15 11:30:00', 1);

-- ---------- AKTIVITA ----------
INSERT INTO activity_log (id, team_id, user_id, action, entity_type, entity_id, message, created_at) VALUES
(1, 1, 2, 'task_moved',     'task',    8,  'Tomas presunul ulohu Kanban board do In Progress', NOW() - INTERVAL 2 HOUR),
(2, 2, 3, 'task_created',   'task',    3,  'Alex vytvoril ulohu Fix navigation bar',           NOW() - INTERVAL 4 HOUR),
(3, 1, 1, 'task_completed', 'task',    9,  'Lea dokoncila ulohu Logo design',                  NOW() - INTERVAL 1 DAY),
(4, 3, 4, 'comment_added',  'comment', 1,  'Oleksandr pridal komentar k ulohe Create database schema', NOW() - INTERVAL 1 DAY);

-- ---------- NOTIFIKACIE ----------
INSERT INTO notifications (user_id, activity_id, message, is_read) VALUES
(1, 1, 'Tomas presunul ulohu Kanban board do In Progress', 0),
(1, 4, 'Oleksandr pridal komentar k ulohe Create database schema', 0),
(2, 3, 'Lea dokoncila ulohu Logo design', 1);

-- ---------- WEBHOOKY ----------
-- URL je len ukazka. Na testovanie nahrad vlastnou URL z testovacieho Discord servera.
INSERT INTO webhooks (team_id, platform, url, events, is_active, created_by) VALUES
(1, 'discord', 'https://discord.com/api/webhooks/TESTOVACIE_ID/TESTOVACI_TOKEN', 'task_moved,task_completed', 0, 1);
