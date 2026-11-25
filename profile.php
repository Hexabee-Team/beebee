<?php

require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/languages.php";
require_once __DIR__ . "/includes/layout.php";

$user = require_login();
$userId = (int) $user["id"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    csrf_verify();

    $action = (string) ($_POST["action"] ?? "");

    if ($action === "save_profile") {

        $name = trim((string) ($_POST["name"] ?? ""));

        if ($name === "" || mb_strlen($name) > 100) {
            flash("error", t("name_invalid"));
        } else {
            $st = db()->prepare("UPDATE users SET name = ? WHERE id = ?");
            $st->execute([$name, $userId]);
            flash("success", t("profile_saved"));
        }

    } elseif ($action === "change_password") {

        $current = (string) ($_POST["current_password"] ?? "");
        $new = (string) ($_POST["new_password"] ?? "");
        $confirm = (string) ($_POST["confirm_password"] ?? "");

        $st = db()->prepare("SELECT password_hash FROM users WHERE id = ?");
        $st->execute([$userId]);
        $hash = (string) $st->fetchColumn();

        if (!password_verify($current, $hash)) {
            flash("error", t("wrong_password"));
        } elseif (strlen($new) < 8 || strlen($new) > 72) {
            flash("error", t("password_length"));
        } elseif ($new !== $confirm) {
            flash("error", t("password_mismatch"));
        } else {
            $st = db()->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $st->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
            session_regenerate_id(true);
            flash("success", t("password_changed"));
        }
    }

    redirect("profile.php");
}

$topbarSearchPlaceholder = t("search_teams_projects_tasks");

render_head(t("profile_settings"), ["pages.css"]);
render_sidebar("");

?>

<main id="mainContent" class="projects-main">

    <?php include __DIR__ . "/topbar.php"; ?>

    <section class="projects-page">

        <h1 class="page-heading"><?= e(t("profile_settings")) ?></h1>

        <?php render_flash(); ?>

        <section class="page-card" style="margin-bottom: 18px; max-width: 520px;">

            <h2><?= e(t("profile")) ?></h2>

            <form method="POST" class="stack-form">

                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_profile">

                <label>
                    <?= e(t("email")) ?>
                    <input type="email" value="<?= e($user["email"]) ?>" disabled>
                </label>

                <label>
                    <?= e(t("name")) ?>
                    <input type="text" name="name" maxlength="100" required value="<?= e($user["name"]) ?>">
                </label>

                <button type="submit" class="primary-button"><?= e(t("save")) ?></button>

            </form>

        </section>

        <section class="page-card" style="max-width: 520px;">

            <h2><?= e(t("change_password")) ?></h2>

            <form method="POST" class="stack-form" autocomplete="off">

                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_password">

                <label>
                    <?= e(t("current_password")) ?>
                    <input type="password" name="current_password" required>
                </label>

                <label>
                    <?= e(t("new_password")) ?>
                    <input type="password" name="new_password" minlength="8" maxlength="72" required>
                </label>

                <label>
                    <?= e(t("confirm_new_password")) ?>
                    <input type="password" name="confirm_password" minlength="8" maxlength="72" required>
                </label>

                <button type="submit" class="primary-button"><?= e(t("save")) ?></button>

            </form>

        </section>

    </section>

</main>

</body>
</html>
