-- Hexabee: ukážkové (testovacie) dáta pre databázu tim_projekt_hexabee2
--
-- Nepovinné. Spusti ich AŽ PO importe tim_projekt_hexabee2.sql, len raz.
-- Slúžia na vyskúšanie aplikácie (tímy, Kanban, kalendár). Na ostrú verziu ich nedávaj.
-- Všetci ukážkoví používatelia majú heslo: test1234
-- (používateľ id 1 "alex" z dumpu zostáva, je členom tímov nižšie)
--
-- phpMyAdmin: vľavo klikni na databázu tim_projekt_hexabee2 -> Import -> tento súbor.

USE tim_projekt_hexabee2;

-- ---------- používatelia ----------
INSERT INTO users (id, name, email, password_hash, role) VALUES
(2, 'Lea',       'lea@test.sk',       '$2y$10$DDQ413N0B/Z6oZREB/FVBuloX7gCxA.215m/nxEzeYWyIoYEO8Mni', 'student'),
(3, 'Tomas',     'tomas@test.sk',     '$2y$10$DDQ413N0B/Z6oZREB/FVBuloX7gCxA.215m/nxEzeYWyIoYEO8Mni', 'student'),
(4, 'Oleksandr', 'oleksandr@test.sk', '$2y$10$DDQ413N0B/Z6oZREB/FVBuloX7gCxA.215m/nxEzeYWyIoYEO8Mni', 'student'),
(5, 'Jozef',     'jozef@test.sk',     '$2y$10$DDQ413N0B/Z6oZREB/FVBuloX7gCxA.215m/nxEzeYWyIoYEO8Mni', 'student'),
(6, 'Ucitel',    'ucitel@test.sk',    '$2y$10$DDQ413N0B/Z6oZREB/FVBuloX7gCxA.215m/nxEzeYWyIoYEO8Mni', 'teacher');

-- ---------- tímy ----------
INSERT INTO teams (id, name, description, invite_code, created_by) VALUES
(1, 'Hexabee',        'Hlavny tim pre univerzitny projekt.',  'HEXA0001', 1),
(2, 'ORBIT Team',     'Astronomicka vzdelavacia aplikacia.',  'ORBT0002', 3),
(3, 'School Project', 'Projekt databazoveho systemu.',        'SCHL0003', 2);

INSERT INTO team_members (team_id, user_id, role) VALUES
(1, 1, 'owner'), (1, 2, 'member'), (1, 3, 'member'), (1, 4, 'member'),
(2, 3, 'owner'), (2, 2, 'member'), (2, 5, 'member'),
(3, 2, 'owner'), (3, 4, 'member'), (3, 1, 'member');

-- ---------- projekty ----------
INSERT INTO projects (id, team_id, name, description, status, created_by) VALUES
(1, 1, 'Portfolio',      'Osobna webstranka',     'ongoing',   1),
(2, 2, 'ORBIT App',      'Vzdelavacia aplikacia', 'ongoing',   3),
(3, 3, 'School Project', 'Databazovy system',     'ongoing',   2),
(4, 1, 'Team Project',   'Platforma Hexabee',     'ongoing',   1),
(5, 1, 'SmartLab',       'Webova aplikacia',      'completed', 1);

-- ---------- úlohy ----------
INSERT INTO tasks (id, team_id, project_id, title, status, priority, position, assigned_to, created_by, due_date, completed_at) VALUES
(1,  1, 1, 'Design landing page',    'todo',        'high',   1, 2, 1, '2026-11-25', NULL),
(2,  3, 3, 'Create database schema', 'todo',        'high',   1, 2, 2, '2026-11-27', NULL),
(3,  2, 2, 'Fix navigation bar',     'todo',        'medium', 1, 3, 3, '2026-11-26', NULL),
(4,  1, 4, 'Write documentation',    'todo',        'low',    2, 4, 1, '2026-12-01', NULL),
(5,  1, 1, 'UI components',          'in_progress', 'medium', 1, 2, 1, '2026-11-30', NULL),
(6,  3, 3, 'Backend connection',     'in_progress', 'high',   1, 2, 2, '2026-11-28', NULL),
(7,  1, 5, 'User authentication',    'in_progress', 'high',   2, 4, 1, '2026-12-05', NULL),
(8,  1, 4, 'Kanban board',           'in_progress', 'medium', 3, 3, 1, '2026-12-08', NULL),
(9,  1, 1, 'Logo design',            'done',        'low',    1, 2, 1, '2026-11-10', '2026-11-09 15:30:00'),
(10, 3, 3, 'Initial database setup', 'done',        'medium', 1, 2, 2, '2026-11-12', '2026-11-12 10:00:00'),
(11, 1, 4, 'Project proposal',       'done',        'medium', 2, 3, 1, '2026-11-05', '2026-11-04 18:20:00');

-- podúlohy: úloha 5 = 4/8 (50 %), úloha 7 = 3/10 (30 %)
INSERT INTO subtasks (task_id, title, is_done) VALUES
(5, 'Button', 1), (5, 'Input', 1), (5, 'Card', 1), (5, 'Modal', 1),
(5, 'Tabs', 0), (5, 'Dropdown', 0), (5, 'Tooltip', 0), (5, 'Toast', 0),
(7, 'Registracia', 1), (7, 'Login', 1), (7, 'Session', 1),
(7, 'Logout', 0), (7, 'Zabudnute heslo', 0), (7, 'Google', 0),
(7, 'GitHub', 0), (7, 'Roly', 0), (7, 'Validacia', 0), (7, 'Testy', 0);

-- ---------- kalendár ----------
INSERT INTO events (team_id, project_id, title, starts_at, ends_at, created_by) VALUES
(1, NULL, 'Team meeting',       '2026-11-25 09:00:00', '2026-11-25 10:00:00', 1),
(3, 3,    'Database discussion', '2026-11-26 14:00:00', '2026-11-26 15:00:00', 2),
(1, 4,    'Final presentation',  '2026-12-15 10:00:00', '2026-12-15 11:30:00', 1);

INSERT INTO deadlines (project_id, title, deadline_date, status) VALUES
(3, 'Database ER diagram',   '2026-11-27', 'pending'),
(1, 'UI Design - main pages', '2026-12-02', 'pending'),
(4, 'Final presentation',     '2026-12-15', 'pending'),
(5, 'SmartLab handover',      '2026-11-10', 'completed');

-- ---------- súbory (len záznamy; nahrávanie súborov aplikácia zatiaľ nemá) ----------
INSERT INTO files (team_id, project_id, task_id, uploaded_by, filename, path, mime_type, size_bytes) VALUES
(1, 1, 1, 2, 'landing-page-draft.pdf', 'uploads/landing-page-draft.pdf', 'application/pdf', 482133);

-- ---------- aktivita ----------
INSERT INTO activity_log (team_id, user_id, action, entity_type, entity_id, message, created_at) VALUES
(1, 2, 'task_completed', 'task', 9, 'Lea completed task "Logo design"', NOW() - INTERVAL 1 DAY),
(2, 3, 'task_created',   'task', 3, 'Task "Fix navigation bar" was created', NOW() - INTERVAL 4 HOUR),
(1, 3, 'task_moved',     'task', 8, 'Tomas moved task "Kanban board" to in_progress', NOW() - INTERVAL 2 HOUR);
