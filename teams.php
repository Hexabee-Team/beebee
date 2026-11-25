<?php

require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/languages.php";
require_once __DIR__ . "/includes/queries.php";
require_once __DIR__ . "/includes/layout.php";

$user = require_login();
$userId = (int) $user["id"];

$topbarSearchPlaceholder = t("search_teams");
$topbarClass = "teams-topbar";
$error = "";

/* vytvorenie tímu / pripojenie k tímu */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    csrf_verify();

    $action = (string) ($_POST["action"] ?? "");

    if ($action === "create_team") {

        $teamName = trim((string) ($_POST["team_name"] ?? ""));
        $description = trim((string) ($_POST["description"] ?? ""));

        if ($teamName === "") {
            $error = t("team_name_required");
        } elseif (mb_strlen($teamName) > 100) {
            $error = t("team_name_too_long");
        } elseif (mb_strlen($description) > 500) {
            $error = t("msg_invalid_input");
        } else {
            try {
                create_team($userId, $teamName, $description);

                $_SESSION["team_message"] = t("msg_team_created");
                header("Location: teams.php");
                exit;
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $error = t("team_create_error");
            }
        }

    } elseif ($action === "join_team") {

        if (join_team($userId, (string) ($_POST["invite_code"] ?? "")) === null) {
            $error = t("msg_invalid_code");
        } else {
            $_SESSION["team_message"] = t("msg_team_joined");
            header("Location: teams.php");
            exit;
        }
    }
}

$success = $_SESSION["team_message"] ?? "";
unset($_SESSION["team_message"]);

$teams = user_teams($userId);

usort($teams, fn(array $a, array $b): int => strcmp((string) $b["created_at"], (string) $a["created_at"]));

render_head(t("my_teams"), ["teams.css"], ["teams.js"]);
render_sidebar("teams");

?>

<main id="mainContent" class="teams-main">

    <?php include __DIR__ . "/topbar.php"; ?>

    <section id="teamsPage">

        <section id="teamsToolbar">

            <section id="teamsCount">
                <strong><?= count($teams) ?></strong>
                <span><?= e(t("my_teams_count")) ?></span>
            </section>

            <button id="openTeamModal" type="button">
                <span aria-hidden="true">+</span><?= e(t("create_team")) ?>
            </button>

        </section>

        <?php if ($success !== ""): ?>
            <p id="teamSuccess"><?= e($success) ?></p>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <p id="teamError"><?= e($error) ?></p>
        <?php endif; ?>

        <?php if (count($teams) > 0): ?>

            <section id="teamsGrid">

                <?php foreach ($teams as $team): ?>

                    <article
                        class="team-card"
                        data-name="<?= e(mb_strtolower($team["name"])) ?>"
                        data-description="<?= e(mb_strtolower((string) $team["description"])) ?>">

                        <header class="team-card-heading">

                            <span class="team-card-icon"><img src="buttons/members.png" alt=""></span>

                            <span class="team-role"><?= e(t($team["role"] === "owner" ? "role_owner" : "role_member")) ?></span>

                        </header>

                        <h2><?= e($team["name"]) ?></h2>

                        <p class="team-description"><?= e((string) $team["description"] !== "" ? (string) $team["description"] : t("no_description")) ?></p>

                        <section class="team-card-details">

                            <span>
                                <img src="buttons/members.png" alt="">
                                <?= (int) $team["members"] ?>
                                <?= e((int) $team["members"] === 1 ? t("member") : t("members_count")) ?>
                            </span>

                            <span><?= e(t("invite_code")) ?>: <?= e($team["invite_code"]) ?></span>

                        </section>

                        <footer class="team-card-footer">

                            <span><?= e(t("created")) ?> <?= e(date("j. n. Y", strtotime((string) $team["created_at"]))) ?></span>

                            <a class="team-open-button" href="tasks.php?team=<?= (int) $team["id"] ?>">
                                <?= e(t("view_team")) ?> →
                            </a>

                        </footer>

                    </article>

                <?php endforeach; ?>

            </section>

            <p id="teamsNoSearchResults" hidden><?= e(t("no_teams_found")) ?></p>

        <?php else: ?>

            <section id="teamsEmptyState">

                <img src="buttons/members.png" alt="">

                <h2><?= e(t("no_teams")) ?></h2>

                <p><?= e(t("no_teams_description")) ?></p>

            </section>

        <?php endif; ?>

    </section>

</main>


<!-- vytvorenie / pripojenie k tímu -->

<section id="teamModal" hidden>

    <section id="teamModalContent" role="dialog" aria-modal="true" aria-labelledby="teamModalTitle">

        <button id="closeTeamModal" type="button" aria-label="<?= e(t("close")) ?>">&times;</button>

        <h2 id="teamModalTitle"><?= e(t("create_team")) ?></h2>

        <p id="teamModalDescription"><?= e(t("create_team_description")) ?></p>

        <form method="POST" action="teams.php">

            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_team">

            <label for="teamName"><?= e(t("team_name")) ?></label>
            <input id="teamName" type="text" name="team_name" maxlength="100" placeholder="<?= e(t("team_name_placeholder")) ?>" required>

            <label for="teamDescription"><?= e(t("team_description")) ?></label>
            <textarea id="teamDescription" name="description" maxlength="500" placeholder="<?= e(t("team_description_placeholder")) ?>"></textarea>

            <button id="submitTeam" type="submit"><?= e(t("create_team")) ?></button>

        </form>

        <hr>

        <h3 id="teamJoinTitle"><?= e(t("join_team")) ?></h3>

        <form method="POST" action="teams.php" id="teamJoinForm">

            <?= csrf_field() ?>
            <input type="hidden" name="action" value="join_team">

            <label for="inviteCode"><?= e(t("invite_code")) ?></label>
            <input id="inviteCode" type="text" name="invite_code" maxlength="8" required>

            <button id="submitJoin" type="submit"><?= e(t("join")) ?></button>

        </form>

    </section>

</section>

</body>
</html>
