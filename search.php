<?php

require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/languages.php";
require_once __DIR__ . "/includes/queries.php";
require_once __DIR__ . "/includes/layout.php";

$user = require_login();
$userId = (int) $user["id"];

/* pole hľadania v hornej lište sa volá "searchbar" */

$query = trim((string) ($_GET["searchbar"] ?? ""));
$query = mb_substr($query, 0, 100);

$results = $query !== "" ? search_all($userId, $query) : [];
$found = array_sum(array_map("count", $results));

$topbarSearchPlaceholder = t("search_teams_projects_tasks");

render_head(t("search_results"), ["pages.css"]);
render_sidebar("");

?>

<main id="mainContent" class="projects-main">

    <?php include __DIR__ . "/topbar.php"; ?>

    <section class="projects-page">

        <h1 class="page-heading"><?= e(t("search_results")) ?></h1>

        <?php if ($query === ""): ?>

            <p class="empty-state"><?= e(t("type_to_search")) ?></p>

        <?php else: ?>

            <p class="page-subheading">„<?= e($query) ?>"</p>

            <?php if ($found === 0): ?>
                <p class="empty-state"><?= e(t("no_results")) ?></p>
            <?php endif; ?>

            <?php if (count($results["teams"]) > 0): ?>

                <section class="page-card search-group">

                    <h2><?= e(t("teams")) ?></h2>

                    <ul class="activity-list">
                        <?php foreach ($results["teams"] as $row): ?>
                            <li>
                                <a href="tasks.php?team=<?= (int) $row["id"] ?>"><?= e($row["name"]) ?></a>
                                <small><?= e((string) $row["detail"]) ?></small>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                </section>

            <?php endif; ?>

            <?php if (count($results["projects"]) > 0): ?>

                <section class="page-card search-group">

                    <h2><?= e(t("projects")) ?></h2>

                    <ul class="activity-list">
                        <?php foreach ($results["projects"] as $row): ?>
                            <li>
                                <a href="tasks.php?team=<?= (int) $row["team_id"] ?>&amp;project=<?= (int) $row["id"] ?>"><?= e($row["name"]) ?></a>
                                <small><?= e((string) $row["detail"]) ?></small>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                </section>

            <?php endif; ?>

            <?php if (count($results["tasks"]) > 0): ?>

                <section class="page-card search-group">

                    <h2><?= e(t("tasks")) ?></h2>

                    <ul class="activity-list">
                        <?php foreach ($results["tasks"] as $row): ?>
                            <li>
                                <a href="tasks.php?team=<?= (int) $row["team_id"] ?>"><?= e($row["name"]) ?></a>
                                <small><?= e(t("status_" . $row["detail"])) ?></small>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                </section>

            <?php endif; ?>

        <?php endif; ?>

    </section>

</main>

</body>
</html>
