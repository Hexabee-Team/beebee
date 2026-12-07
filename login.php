<?php
require_once 'includes/languages.php';
require_once 'includes/database.php';
require_once 'includes/cookies.php';

if (remember_me_login($pdo)) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = t('auth_error_required');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = t('auth_error_email');
    } else {
        // Find user by email
        $stmt = $pdo->prepare(
            'SELECT id, name, email, password_hash FROM users WHERE email = :email'
        );

        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        // Verify password
        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            
            if (!empty($_POST['remember_me'])) {
                remember_me_create($pdo, (int) $user['id']);
            }

            header('Location: index.php');
            exit;
        } else {
            $error = t('auth_error_login');
        }
    }
}
?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLanguage) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(t("auth_sign_in")) ?> | Hexabee</title>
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
        <img src="assets/logo.png" alt="Hexabee logo">
        <h1>Hexabee</h1>

        <span><?= htmlspecialchars(t("auth_tagline_1")) ?></span>
        <span><?= htmlspecialchars(t("auth_tagline_2")) ?></span>

        <p>
            <?= htmlspecialchars(t("auth_intro")) ?>
        </p>
    </div>

    <div id="ContainerRegister">

        <div id="ContainerChoose">
            <a href="login.php" class="BoxChoose active"><?= htmlspecialchars(t("auth_sign_in")) ?></a>
            <a href="register.php" class="BoxChoose"><?= htmlspecialchars(t("auth_sign_up")) ?></a>
        </div>

        <h1><?= htmlspecialchars(t("auth_welcome")) ?></h1>
        <p><?= htmlspecialchars(t("auth_login_subtitle")) ?></p>

        <?php if ($error !== ''): ?>
            <div id="ErrorMessage">
                <p><?= htmlspecialchars($error) ?></p>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">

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
            <label class="remember-me">
                <input type="checkbox" name="remember_me" value="1"
                    <?= !empty($_POST['remember_me']) ? 'checked' : '' ?>>
                <?= htmlspecialchars(t("auth_remember")) ?>
            </label>

            <button type="submit"><?= htmlspecialchars(t("auth_login_button")) ?></button>

        </form>

    </div>
<?php include __DIR__ . "/includes/cookie_banner.php"; ?>
</body>
</html>
