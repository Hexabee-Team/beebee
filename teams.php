<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/languages.php";
require_once __DIR__ . "/includes/database.php";

$userId = (int) $_SESSION["user_id"];
$topbarSearchPlaceholder = t("search_teams");
$topbarClass = "teams-topbar";
$error = "";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $teamName = trim($_POST["team_name"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $csrfToken = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $csrfToken)) {
        $error = t("invalid_request");
    } elseif ($teamName === "") {
        $error = t("team_name_required");
    } elseif (mb_strlen($teamName) > 100) {
        $error = t("team_name_too_long");
    } else {
        try {
            $pdo->beginTransaction();
            $inviteCode = strtoupper(bin2hex(random_bytes(4)));

            $insertTeam = $pdo->prepare(
                "INSERT INTO teams (name, description, invite_code, created_by)
                 VALUES (:name, :description, :invite_code, :created_by)"
            );
            $insertTeam->execute([
                "name" => $teamName,
                "description" => $description,
                "invite_code" => $inviteCode,
                "created_by" => $userId
            ]);

            $teamId = $pdo->lastInsertId();
            $insertMember = $pdo->prepare(
                "INSERT INTO team_members (team_id, user_id, role)
                 VALUES (:team_id, :user_id, 'owner')"
            );
            $insertMember->execute(["team_id" => $teamId, "user_id" => $userId]);
            $pdo->commit();

            $_SESSION["team_message"] = t("team_created");
            header("Location: teams.php");
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($e->getMessage());
            $error = t("team_create_error");
        }
    }
}

$success = $_SESSION["team_message"] ?? "";
unset($_SESSION["team_message"]);

$stmt = $pdo->prepare(
    "SELECT teams.id, teams.name, teams.description, teams.invite_code,
            teams.created_at, team_members.role,
            COUNT(all_members.user_id) AS member_count
     FROM team_members
     INNER JOIN teams ON teams.id = team_members.team_id
     LEFT JOIN team_members AS all_members ON all_members.team_id = teams.id
     WHERE team_members.user_id = :user_id
     GROUP BY teams.id, teams.name, teams.description, teams.invite_code,
              teams.created_at, team_members.role
     ORDER BY teams.created_at DESC"
);
$stmt->execute(["user_id" => $userId]);
$teams = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLanguage, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t("my_teams") ?> | HEXABEE</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/topbar.css">
    <link rel="stylesheet" href="assets/css/teams.css">
     <link rel="stylesheet" href="assets/css/copyright.css">
    <script src="assets/js/script.js" defer></script>
    <script src="assets/js/teams.js" defer></script>
</head>
<body id="teamsBody">
    <aside id="sidebar">
        <a href="index.php" id="sidebarlogo">
            <img src="assets/logo.png" id="iconLogo" alt="HEXABEE logo">
            <span>HEXABEE</span>
        </a>
        <nav id="sidebarNav">
            <a href="index.php" class="nav-item"><img src="buttons/home_buttons.png" class="nav-icon" alt=""><span><?= t("dashboard") ?></span></a>
            <a href="teams.php" class="nav-item active" aria-current="page"><img src="buttons/members.png" class="nav-icon" alt=""><span><?= t("my_teams") ?></span></a>
            <a href="projects.php" class="nav-item"><img src="buttons/projects.png" class="nav-icon" alt=""><span><?= t("projects") ?></span></a>
            <a href="tasks.php" class="nav-item"><img src="buttons/tasks.png" class="nav-icon" alt=""><span><?= t("tasks") ?></span></a>
            <a href="calendar.php" class="nav-item"><img src="buttons/calendar.png" class="nav-icon" alt=""><span><?= t("calendar") ?></span></a>
            <a href="files.php" class="nav-item"><img src="buttons/files.png" class="nav-icon" alt=""><span><?= t("files") ?></span></a>
            <a href="members.php" class="nav-item"><img src="buttons/add_members.png" class="nav-icon" alt=""><span><?= t("members") ?></span></a>
        </nav>
    </aside>

    <main id="mainContent" class="teams-main">
        <?php include __DIR__ . "/topbar.php"; ?>
        <section id="teamsPage">
            <div id="teamsToolbar">
                <div id="teamsCount">
                    <strong><?= count($teams) ?></strong>
                    <span><?= t("my_teams_count") ?></span>
                </div>
                <button id="openTeamModal" type="button"><span aria-hidden="true">+</span><?= t("create_team") ?></button>
            </div>

            <?php if ($success !== ""): ?><p id="teamSuccess"><?= htmlspecialchars($success) ?></p><?php endif; ?>
            <?php if ($error !== ""): ?><p id="teamError"><?= htmlspecialchars($error) ?></p><?php endif; ?>

            <?php if ($teams): ?>
                <section id="teamsGrid">
                    <?php foreach ($teams as $team): ?>
                        <article class="team-card" data-name="<?= htmlspecialchars(mb_strtolower($team["name"]), ENT_QUOTES, 'UTF-8') ?>" data-description="<?= htmlspecialchars(mb_strtolower($team["description"] ?? ""), ENT_QUOTES, 'UTF-8') ?>">
                            <div class="team-card-heading">
                                <div class="team-card-icon"><img src="buttons/members.png" alt=""></div>
                                <span class="team-role"><?= t($team["role"] === "owner" ? "owner" : "member_role") ?></span>
                            </div>
                            <h2><?= htmlspecialchars($team["name"]) ?></h2>
                            <p class="team-description"><?= htmlspecialchars($team["description"] ?: t("no_description")) ?></p>
                            <div class="team-card-details">
                                <span><img src="buttons/members.png" alt=""><?= (int)$team["member_count"] ?> <?= (int)$team["member_count"] === 1 ? t("member") : t("members_count") ?></span>
                                <span><?= t("invite_code") ?>: <?= htmlspecialchars($team["invite_code"]) ?></span>
                            </div>
                            <div class="team-card-footer">
                                <span><?= t("created") ?> <?= date("d M Y", strtotime($team["created_at"])) ?></span>
                                <button type="button" class="team-open-button">
                                    View team →
                                </button>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </section>
                <p id="teamsNoSearchResults" hidden><?= t("no_teams_found") ?></p>
            <?php else: ?>
                <section id="teamsEmptyState">
                    <img src="buttons/members.png" alt="">
                    <h2><?= t("no_teams") ?></h2>
                    <p><?= t("no_teams_description") ?></p>
                </section>
            <?php endif; ?>
        </section>
    </main>

    <section id="teamModal" hidden>
        <div id="teamModalContent" role="dialog" aria-modal="true" aria-labelledby="teamModalTitle">
            <button id="closeTeamModal" type="button" aria-label="<?= t("close") ?>">&times;</button>
            <h2 id="teamModalTitle"><?= t("create_team") ?></h2>
            <p id="teamModalDescription"><?= t("create_team_description") ?></p>
            <form method="POST" action="teams.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, 'UTF-8') ?>">
                <label for="teamName"><?= t("team_name") ?></label>
                <input id="teamName" type="text" name="team_name" maxlength="100" placeholder="<?= t("team_name_placeholder") ?>" required>
                <label for="teamDescription"><?= t("team_description") ?></label>
                <textarea id="teamDescription" name="description" placeholder="<?= t("team_description_placeholder") ?>"></textarea>
                <button id="submitTeam" type="submit"><?= t("create_team") ?></button>
            </form>
        </div>
    </section>
<?php include __DIR__ . "/includes/cookie_banner.php"; 
include __DIR__ . "/copyright.php"; ?>
</body>
</html>
