<?php
require_once 'includes/languages.php';
require_once 'includes/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($name === '' || $email === '' || $password === '') {
        $error = t('auth_error_required');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = t('auth_error_email');
    } elseif (strlen($password) < 8) {
        $error = t('auth_error_password_length');
    } elseif ($password !== $confirmPassword) {
        $error = t('auth_error_password_match');
    } else {
        // Check whether the email is already registered
        $check = $pdo->prepare(
            'SELECT id FROM users WHERE email = :email'
        );
        $check->execute(['email' => $email]);

        if ($check->fetch()) {
            $error = t('auth_error_email_exists');
        } else {
            // Hash the password before saving it
            $passwordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $insert = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash, role)
                 VALUES (:name, :email, :password_hash, :role)'
            );

            $insert->execute([
                'name' => $name,
                'email' => $email,
                'password_hash' => $passwordHash,
                'role' => 'student'
            ]);

            // Log the user in after registration
            session_regenerate_id(true);

            $_SESSION['user_id'] = $pdo->lastInsertId();
            $_SESSION['user_name'] = $name;

            header('Location: index.php');
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLanguage) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(t("auth_sign_up")) ?> | Hexabee</title>
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>
    <?php
    $languageQuery = $_GET;
    unset($languageQuery["lang"]);
    $englishUrl = $_SERVER["PHP_SELF"] . "?" . http_build_query(array_merge($languageQuery, ["lang" => "en"]));
    $slovakUrl = $_SERVER["PHP_SELF"] . "?" . http_build_query(array_merge($languageQuery, ["lang" => "sk"]));
    ?>
    <nav id="AuthLanguageSwitch" class="language-switcher" aria-label="Select language">
        <a href="<?= htmlspecialchars($englishUrl, ENT_QUOTES, 'UTF-8') ?>"
           class="<?= $currentLanguage === 'en' ? 'active' : '' ?>"
           <?= $currentLanguage === 'en' ? 'aria-current="true"' : '' ?>>EN</a>
        <span aria-hidden="true">|</span>
        <a href="<?= htmlspecialchars($slovakUrl, ENT_QUOTES, 'UTF-8') ?>"
           class="<?= $currentLanguage === 'sk' ? 'active' : '' ?>"
           <?= $currentLanguage === 'sk' ? 'aria-current="true"' : '' ?>>SK</a>
    </nav>
    <div id="ContainerStartText">
        <img src="assets/logo.png" alt="logo.icon">
        <h1>Hexabee</h1>
        <br>
        <span><?= htmlspecialchars(t("auth_tagline_1")) ?></span>
        <span><?= htmlspecialchars(t("auth_tagline_2")) ?></span>
        <p><?= htmlspecialchars(t("auth_intro")) ?></p>
    </div>

    <div id="ContainerRegister">
        <div id="ContainerChoose">
            <a href="login.php" class="BoxChoose"><?= htmlspecialchars(t("auth_sign_in")) ?></a>
            <a href="register.php" class="BoxChoose active"><?= htmlspecialchars(t("auth_sign_up")) ?></a>
        </div>
        <h1><?= htmlspecialchars(t("auth_create_title")) ?></h1>
        <p><?= htmlspecialchars(t("auth_register_subtitle")) ?></p>

        <?php if ($error !== ''): ?>
            <span id="ErrorMessage">
                <p>
                    <?= htmlspecialchars($error) ?>
                </p>
            </span>
        <?php endif; ?>

        <form method="POST" action="register.php">

            <label for="name"><?= htmlspecialchars(t("auth_full_name")) ?></label>
            <input
                type="text"
                id="name"
                name="name"
                required
                value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
            >

            <label for="email"><?= htmlspecialchars(t("auth_email")) ?></label>
            <input
                type="email"
                id="email"
                name="email"
                required
                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
            >

            <label for="password"><?= htmlspecialchars(t("auth_password")) ?></label>
            <input
                type="password"
                id="password"
                name="password"
                required
            >

            <label for="confirm_password"><?= htmlspecialchars(t("auth_confirm_password")) ?></label>
            <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                required
            >

            <button type="submit"><?= htmlspecialchars(t("auth_register_button")) ?></button>
        </form>
    </div>
<?php include __DIR__ . "/includes/cookie_banner.php"; ?>
</body>
</html>
