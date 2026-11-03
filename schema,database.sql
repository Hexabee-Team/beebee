-- Hexabee: databazova schema 
CREATE DATABASE IF NOT EXISTS hexabee
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hexabee;

--  POUZIVATELIA 
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100)  NOT NULL,
  email         VARCHAR(190)  NOT NULL UNIQUE,
  password_hash VARCHAR(255)  NULL,              -- NULL ak sa prihlasuje len cez Google/GitHub
  avatar_url    VARCHAR(255)  NULL,
  role          ENUM('student','teacher') NOT NULL DEFAULT 'student',
  created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Prihlasenie cez Google / GitHub
CREATE TABLE oauth_accounts (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NOT NULL,
  provider         ENUM('google','github') NOT NULL,
  provider_user_id VARCHAR(190) NOT NULL,
  UNIQUE KEY uq_provider (provider, provider_user_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

--  TIMY 
CREATE TABLE teams (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL,
  description TEXT         NULL,
  icon_url    VARCHAR(255) NULL,
  invite_code CHAR(8)      NOT NULL UNIQUE,      -- "Join or create a team"
  created_by  INT UNSIGNED NOT NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE team_members (
  team_id   INT UNSIGNED NOT NULL,
  user_id   INT UNSIGNED NOT NULL,
  role      ENUM('owner','member') NOT NULL DEFAULT 'member',
  joined_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (team_id, user_id),
  FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

--  PROJEKTY 
CREATE TABLE projects (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  team_id     INT UNSIGNED NOT NULL,
  name        VARCHAR(120) NOT NULL,
  description TEXT         NULL,
  cover_url   VARCHAR(255) NULL,
  status      ENUM('ongoing','completed') NOT NULL DEFAULT 'ongoing',
  created_by  INT UNSIGNED NOT NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (team_id)    REFERENCES teams(id) ON DELETE CASCADE,
  FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

--  ULOHY 
CREATE TABLE tasks (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  team_id     INT UNSIGNED NOT NULL,
  project_id  INT UNSIGNED NULL,
  title       VARCHAR(190) NOT NULL,
  description TEXT         NULL,
  status      ENUM('todo','in_progress','done') NOT NULL DEFAULT 'todo',
  position    INT UNSIGNED NOT NULL DEFAULT 0,   -- poradie karty v stlpci
  assigned_to INT UNSIGNED NULL,
  created_by  INT UNSIGNED NOT NULL,
  due_date    DATE         NULL,
  completed_at DATETIME    NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_board (team_id, status, position),
  KEY idx_assignee (assigned_to),
  KEY idx_due (due_date),
  FOREIGN KEY (team_id)     REFERENCES teams(id)    ON DELETE CASCADE,
  FOREIGN KEY (project_id)  REFERENCES projects(id) ON DELETE SET NULL,
  FOREIGN KEY (assigned_to) REFERENCES users(id)    ON DELETE SET NULL,
  FOREIGN KEY (created_by)  REFERENCES users(id)
) ENGINE=InnoDB;

-- Podulohy: z nich sa pocita progres (napr. 10/20 = 50 %)
CREATE TABLE subtasks (
  id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  task_id  INT UNSIGNED NOT NULL,
  title    VARCHAR(190) NOT NULL,
  is_done  TINYINT(1)   NOT NULL DEFAULT 0,
  FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE comments (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  task_id    INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NOT NULL,
  body       TEXT         NOT NULL,
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

--  KALENDAR 
CREATE TABLE events (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  team_id     INT UNSIGNED NOT NULL,
  project_id  INT UNSIGNED NULL,
  title       VARCHAR(190) NOT NULL,
  location    VARCHAR(120) NULL,                 -- napr. "Online"
  starts_at   DATETIME     NOT NULL,
  ends_at     DATETIME     NULL,
  created_by  INT UNSIGNED NOT NULL,
  KEY idx_start (team_id, starts_at),
  FOREIGN KEY (team_id)    REFERENCES teams(id)    ON DELETE CASCADE,
  FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
  FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

--  SUBORY 
CREATE TABLE files (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  team_id     INT UNSIGNED NOT NULL,
  project_id  INT UNSIGNED NULL,
  task_id     INT UNSIGNED NULL,
  uploaded_by INT UNSIGNED NOT NULL,
  filename    VARCHAR(190) NOT NULL,
  path        VARCHAR(255) NOT NULL,
  mime_type   VARCHAR(100) NULL,
  size_bytes  BIGINT UNSIGNED NOT NULL DEFAULT 0,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (team_id)     REFERENCES teams(id)    ON DELETE CASCADE,
  FOREIGN KEY (project_id)  REFERENCES projects(id) ON DELETE SET NULL,
  FOREIGN KEY (task_id)     REFERENCES tasks(id)    ON DELETE SET NULL,
  FOREIGN KEY (uploaded_by) REFERENCES users(id)
) ENGINE=InnoDB;

--  AKTIVITA 
CREATE TABLE activity_log (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  team_id     INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NOT NULL,
  action      VARCHAR(40)  NOT NULL,             -- task_created, task_moved, task_completed, comment_added, member_joined...
  entity_type ENUM('team','project','task','comment','file','event') NOT NULL,
  entity_id   INT UNSIGNED NOT NULL,
  message     VARCHAR(255) NOT NULL,             -- napr. "Jozef dokoncil ulohu X"
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_team_time (team_id, created_at),
  FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

--  NOTIFIKACIE  
CREATE TABLE notifications (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  activity_id BIGINT UNSIGNED NULL,
  message     VARCHAR(255) NOT NULL,
  is_read     TINYINT(1)   NOT NULL DEFAULT 0,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_unread (user_id, is_read),
  FOREIGN KEY (user_id)     REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (activity_id) REFERENCES activity_log(id) ON DELETE SET NULL
) ENGINE=InnoDB;

--  WEBHOOKY (Discord ) 
CREATE TABLE webhooks (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  team_id     INT UNSIGNED NOT NULL,
  platform    ENUM('discord','slack') NOT NULL,
  url         VARCHAR(500) NOT NULL,
  events      SET('task_created','task_moved','task_completed','comment_added','member_joined')
              NOT NULL DEFAULT 'task_completed',
  is_active   TINYINT(1)   NOT NULL DEFAULT 1,
  created_by  INT UNSIGNED NOT NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (team_id)    REFERENCES teams(id) ON DELETE CASCADE,
  FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- Log odoslanych webhookov (na ladenie a testovanie)
CREATE TABLE webhook_deliveries (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  webhook_id   INT UNSIGNED NOT NULL,
  activity_id  BIGINT UNSIGNED NULL,
  http_status  SMALLINT NULL,
  error        VARCHAR(255) NULL,
  sent_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (webhook_id)  REFERENCES webhooks(id) ON DELETE CASCADE,
  FOREIGN KEY (activity_id) REFERENCES activity_log(id) ON DELETE SET NULL
) ENGINE=InnoDB;

--  POHLADY 
-- Progres ulohy z poduloh (50 % = 10/20)
CREATE VIEW v_task_progress AS
SELECT t.id AS task_id,
       COUNT(s.id)                       AS subtasks_total,
       COALESCE(SUM(s.is_done), 0)       AS subtasks_done,
       CASE WHEN t.status = 'done' THEN 100
            WHEN COUNT(s.id) = 0 THEN 0
            ELSE ROUND(100 * SUM(s.is_done) / COUNT(s.id)) END AS progress_pct
FROM tasks t
LEFT JOIN subtasks s ON s.task_id = t.id
GROUP BY t.id, t.status;

-- Ucitelsky prehlad: vsetky timy a ich progres
CREATE VIEW v_teacher_overview AS
SELECT tm.id AS team_id, tm.name AS team_name,
       (SELECT COUNT(*) FROM team_members m WHERE m.team_id = tm.id) AS members,
       COUNT(t.id)                                   AS tasks_total,
       SUM(t.status = 'todo')                        AS todo,
       SUM(t.status = 'in_progress')                 AS in_progress,
       SUM(t.status = 'done')                        AS done,
       ROUND(100 * SUM(t.status = 'done') / NULLIF(COUNT(t.id), 0)) AS done_pct,
       MAX(t.updated_at)                             AS last_activity
FROM teams tm
LEFT JOIN tasks t ON t.team_id = tm.id
GROUP BY tm.id, tm.name;
