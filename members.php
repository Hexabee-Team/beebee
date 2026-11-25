<?php

require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/languages.php";
require_once __DIR__ . "/includes/queries.php";
require_once __DIR__ . "/includes/layout.php";

$user = require_login();
$userId = (int) $user["id"];

$teams = user_teams($userId);

$topbarSearchPlaceholder = t("search_teams_projects_tasks");

render_head(t("members"), ["pages.css"]);
render_sidebar("members");

?>

<main id="mainContent" class="projects-main">

    <?php include __DIR__ . "/topbar.php"; ?>

    <section class="projects-page">

        <h1 class="page-heading"><?= e(t("members")) ?></h1>

        <?php render_flash(); ?>

        <?php if (count($teams) === 0): ?>
            <p class="empty-state"><?= e(t("no_teams")) ?></p>
        <?php endif; ?>

        <?php foreach ($teams as $team): ?>

            <section class="page-card" style="margin-bottom: 18px;">

                <h2><?= e($team["name"]) ?></h2>

                <table class="data-table">

                    <thead>
                        <tr>
                            <th><?= e(t("members")) ?></th>
                            <th><?= e(t("email")) ?></th>
                            <th><?= e(t("role")) ?></th>
                            <th><?= e(t("joined")) ?></th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach (team_members((int) $team["id"]) as $member): ?>

                            <tr>
                                <td><?= e($member["name"]) ?></td>
                                <td><?= e($member["email"]) ?></td>
                                <td>
                                    <span class="badge">
                                        <?= e(t($member["role"] === "owner" ? "role_owner" : "role_member")) ?>
                                    </span>
                                </td>
                                <td><?= e(substr($member["joined_at"], 0, 10)) ?></td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </section>

        <?php endforeach; ?>

    </section>

</main>

</body>
</html>
