<?php

require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/languages.php";
require_once __DIR__ . "/includes/database.php";

$userId = (int) $_SESSION["user_id"];

$topbarSearchPlaceholder = t("search_teams_projects_tasks");
$topbarClass = "members-topbar";

/* Load members from all teams available to the current user */

$membersStmt = $pdo->prepare(
    "SELECT DISTINCT
        users.name,
        users.email,
        team_members.role,
        team_members.joined_at
     FROM team_members
     INNER JOIN users
        ON users.id = team_members.user_id
     INNER JOIN team_members AS current_membership
        ON current_membership.team_id = team_members.team_id
     WHERE current_membership.user_id = :user_id
     ORDER BY users.name ASC"
);

$membersStmt->execute(["user_id" => $userId]);
$members = $membersStmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLanguage, ENT_QUOTES, "UTF-8") ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e(t("members")) ?> | HEXABEE</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/projects.css">
    <link rel="stylesheet" href="assets/css/topbar.css">
    <link rel="stylesheet" href="assets/css/members_files.css">
    <link rel="stylesheet" href="assets/css/copyright.css">
    <script src="assets/js/script.js" defer></script>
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

            <a href="projects.php" class="nav-item">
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

            <a href="members.php" class="nav-item active" aria-current="page">
                <img src="buttons/add_members.png" class="nav-icon" alt="">
                <span><?= t("members") ?></span>
            </a>

        </nav>

    </aside>

    <main id="mainContent" class="projects-main">

        <?php include __DIR__ . "/topbar.php"; ?>

        <section class="projects-page members-page">

            <div class="members-heading-row">
                <h1 class="page-heading"><?= e(t("members")) ?></h1>
            </div>

            <?php render_flash(); ?>

            <section class="page-card members-card">

                <?php if (empty($members)): ?>

                    <p class="empty-state"><?= e(t("no_teams")) ?></p>

                <?php else: ?>

                    <div class="members-table-wrapper">

                        <table class="data-table">

                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th><?= e(t("email")) ?></th>
                                    <th><?= e(t("role")) ?></th>
                                    <th><?= e(t("joined")) ?></th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($members as $member): ?>

                                    <tr>
                                        <td class="member-name-cell">
                                            <?= e($member["name"]) ?>
                                        </td>

                                        <td>
                                            <?= e($member["email"]) ?>
                                        </td>

                                        <td>
                                            <span class="member-role">
                                                <?= e(ucfirst((string) $member["role"])) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?= e(substr($member["joined_at"], 0, 10)) ?>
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
<?php include __DIR__ . "/includes/cookie_banner.php"; 
include __DIR__ . "/copyright.php"; ?>
</body>
</html>
