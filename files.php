<?php

require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/languages.php";
require_once __DIR__ . "/includes/database.php";

$userId = (int) $_SESSION["user_id"];

$topbarSearchPlaceholder = t("search_teams_projects_tasks");
$topbarClass = "files-topbar";

/* Format file size */

function format_size(int $bytes): string
{
    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 1) . " MB";
    }

    if ($bytes >= 1024) {
        return round($bytes / 1024, 1) . " KB";
    }

    return $bytes . " B";
}

/* Load teams available to the current user */

$teamStmt = $pdo->prepare(
    "SELECT teams.id, teams.name
     FROM teams
     INNER JOIN team_members
        ON team_members.team_id = teams.id
     WHERE team_members.user_id = :user_id
     ORDER BY teams.name"
);

$teamStmt->execute(["user_id" => $userId]);
$teams = $teamStmt->fetchAll(PDO::FETCH_ASSOC);

/* Upload file */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["upload_file"])) {

    csrf_verify();

    $teamId = (int) ($_POST["team_id"] ?? 0);

    $membershipStmt = $pdo->prepare(
        "SELECT id
         FROM team_members
         WHERE team_id = :team_id AND user_id = :user_id"
    );

    $membershipStmt->execute([
        "team_id" => $teamId,
        "user_id" => $userId
    ]);

    $isMember = $membershipStmt->fetchColumn();

    if (!$isMember) {
        $_SESSION["flash"] = "You do not have access to this team.";
        redirect("files.php");
    }

    if (
        !isset($_FILES["file"]) ||
        $_FILES["file"]["error"] !== UPLOAD_ERR_OK
    ) {
        $_SESSION["flash"] = "Please select a valid file.";
        redirect("files.php");
    }

    $uploadedFile = $_FILES["file"];

    $maxFileSize = 25 * 1024 * 1024;

    if ($uploadedFile["size"] > $maxFileSize) {
        $_SESSION["flash"] = "The maximum file size is 25 MB.";
        redirect("files.php");
    }

    $originalName = basename($uploadedFile["name"]);
    $originalName = preg_replace('/[\x00-\x1F\/\\\\]/', '', $originalName);
    $originalName = mb_substr($originalName, 0, 190);

    if ($originalName === "") {
        $_SESSION["flash"] = "Invalid file name.";
        redirect("files.php");
    }

    $uploadDirectory = __DIR__ . "/uploads/files/";

    if (
        !is_dir($uploadDirectory) &&
        !mkdir($uploadDirectory, 0755, true)
    ) {
        $_SESSION["flash"] = "Could not create the upload directory.";
        redirect("files.php");
    }

    $storedName = bin2hex(random_bytes(16)) . "_" . $originalName;
    $absolutePath = $uploadDirectory . $storedName;
    $relativePath = "uploads/files/" . $storedName;

    $mimeType = null;

    if (function_exists("finfo_open")) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);

        if ($finfo) {
            $mimeType = finfo_file($finfo, $uploadedFile["tmp_name"]);
            finfo_close($finfo);
        }
    }

    if (!move_uploaded_file($uploadedFile["tmp_name"], $absolutePath)) {
        $_SESSION["flash"] = "Could not save the uploaded file.";
        redirect("files.php");
    }

    try {
        $insertStmt = $pdo->prepare(
            "INSERT INTO files
                (team_id, project_id, task_id, uploaded_by,
                 filename, path, mime_type, size_bytes)
             VALUES
                (:team_id, NULL, NULL, :uploaded_by,
                 :filename, :path, :mime_type, :size_bytes)"
        );

        $insertStmt->execute([
            "team_id" => $teamId,
            "uploaded_by" => $userId,
            "filename" => $originalName,
            "path" => $relativePath,
            "mime_type" => $mimeType,
            "size_bytes" => (int) $uploadedFile["size"]
        ]);

        $_SESSION["flash"] = "File uploaded successfully.";

    } catch (PDOException $exception) {

        if (is_file($absolutePath)) {
            unlink($absolutePath);
        }

        $_SESSION["flash"] = "Could not save file information.";
    }

    redirect("files.php");
}

/* Load files available to the current user */

$filesStmt = $pdo->prepare(
    "SELECT files.filename, files.size_bytes, files.created_at,
            teams.name AS team_name,
            projects.name AS project_name,
            users.name AS uploader
     FROM files
     INNER JOIN teams
        ON teams.id = files.team_id
     INNER JOIN team_members
        ON team_members.team_id = teams.id
     INNER JOIN users
        ON users.id = files.uploaded_by
     LEFT JOIN projects
        ON projects.id = files.project_id
     WHERE team_members.user_id = :user_id
     ORDER BY files.created_at DESC"
);

$filesStmt->execute(["user_id" => $userId]);
$files = $filesStmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLanguage, ENT_QUOTES, "UTF-8") ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e(t("files")) ?> | HEXABEE</title>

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

            <a href="files.php" class="nav-item active" aria-current="page">
                <img src="buttons/files.png" class="nav-icon" alt="">
                <span><?= t("files") ?></span>
            </a>

            <a href="members.php" class="nav-item">
                <img src="buttons/add_members.png" class="nav-icon" alt="">
                <span><?= t("members") ?></span>
            </a>

        </nav>

    </aside>

    <main id="mainContent" class="projects-main">

        <?php include __DIR__ . "/topbar.php"; ?>

        <section class="projects-page files-page">

            <div class="files-heading-row">

                <h1 class="page-heading"><?= e(t("files")) ?></h1>

                <?php if (!empty($teams)): ?>

                    <form class="add-file-form"
                          method="POST"
                          enctype="multipart/form-data">

                        <?= csrf_field() ?>

                        <select name="team_id" required aria-label="Select team">
                            <?php foreach ($teams as $team): ?>
                                <option value="<?= (int) $team["id"] ?>">
                                    <?= e($team["name"]) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <label class="add-file-button">
                            <span>+</span>Add file<input
                                type="file"
                                name="file"
                                required
                                onchange="this.form.requestSubmit()"
                            >
                        </label>

                        <input type="hidden" name="upload_file" value="1">

                    </form>

                <?php endif; ?>

            </div>

            <?php render_flash(); ?>

            <section class="page-card files-card">

                <?php if (empty($files)): ?>

                    <p class="empty-state"><?= e(t("no files uploaded yet")) ?></p>

                <?php else: ?>

                    <div class="files-table-wrapper">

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
                                        <td class="file-name-cell">
                                            <?= e($file["filename"]) ?>
                                        </td>

                                        <td><?= e($file["team_name"]) ?></td>

                                        <td>
                                            <?= e((string) ($file["project_name"] ?? "")) ?>
                                        </td>

                                        <td>
                                            <?= e(format_size((int) $file["size_bytes"])) ?>
                                        </td>

                                        <td><?= e($file["uploader"]) ?></td>

                                        <td>
                                            <?= e(substr($file["created_at"], 0, 10)) ?>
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
