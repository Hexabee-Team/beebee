<?php

require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/languages.php";
require_once __DIR__ . "/includes/queries.php";
require_once __DIR__ . "/includes/layout.php";

$user = require_login();
$userId = (int) $user["id"];

$files = user_files($userId);

/* veľkosť súboru v čitateľnej podobe */

function format_size(int $bytes): string
{
    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 1) . " MB";
    }

    if ($bytes >= 1024) {
        return round($bytes / 1024) . " KB";
    }

    return $bytes . " B";
}

$topbarSearchPlaceholder = t("search_teams_projects_tasks");

render_head(t("files"), ["pages.css"]);
render_sidebar("files");

?>

<main id="mainContent" class="projects-main">

    <?php include __DIR__ . "/topbar.php"; ?>

    <section class="projects-page">

        <h1 class="page-heading"><?= e(t("files")) ?></h1>

        <?php render_flash(); ?>

        <?php if (count($files) === 0): ?>

            <p class="empty-state"><?= e(t("no_files")) ?></p>

        <?php else: ?>

            <section class="page-card">

                <table class="data-table">

                    <thead>
                        <tr>
                            <th><?= e(t("file_name")) ?></th>
                            <th><?= e(t("team")) ?></th>
                            <th><?= e(t("project")) ?></th>
                            <th><?= e(t("file_size")) ?></th>
                            <th><?= e(t("uploaded_by")) ?></th>
                            <th><?= e(t("uploaded")) ?></th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($files as $file): ?>

                            <tr>
                                <td><?= e($file["filename"]) ?></td>
                                <td><?= e($file["team_name"]) ?></td>
                                <td><?= e((string) $file["project_name"]) ?></td>
                                <td><?= e(format_size((int) $file["size_bytes"])) ?></td>
                                <td><?= e($file["uploader"]) ?></td>
                                <td><?= e(substr($file["created_at"], 0, 10)) ?></td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </section>

        <?php endif; ?>

    </section>

</main>

</body>
</html>
