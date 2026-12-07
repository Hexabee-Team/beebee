<?php
session_start();
require_once 'includes/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($name === '' || $email === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must contain at least 8 characters.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        // Check whether the email is already registered
        $check = $pdo->prepare(
            'SELECT id FROM users WHERE email = :email'
        );
        $check->execute(['email' => $email]);

        if ($check->fetch()) {
            $error = 'This email is already registered.';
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
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Hexabee</title>
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>
    <div id="ContainerStartText">
        <img src="assets/logo.png" alt="logo.icon">
        <h1>Hexabee</h1>
        <br>
        <span>Build together.</span>
        <span>Get things done.</span>
        <p>Organize your teams, manage projects and turn ideas into progress.</p>
    </div>

    <div id="ContainerRegister">
        <div id="ContainerChoose">
            <a href="login.php" class="BoxChoose">Sign in</a>
            <a href="register.php" class="BoxChoose active">Sign up</a>
        </div>
        <h1>Create an account</h1>
        <p>Join HEXABEE and start managing your projects.</p>

        <?php if ($error !== ''): ?>
            <span id="ErrorMessage">
                <p>
                    <?= htmlspecialchars($error) ?>
                </p>
            </span>
        <?php endif; ?>

        <form method="POST" action="register.php">

            <label for="name">Full name</label>
            <input
                type="text"
                id="name"
                name="name"
                required
                value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
            >

            <label for="email">Email</label>
            <input
                type="email"
                id="email"
                name="email"
                required
                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
            >

            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                required
            >

            <label for="confirm_password">Confirm password</label>
            <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                required
            >

            <button type="submit">Create account</button>
        </form>
    </div>
<?php include __DIR__ . "/includes/cookie_banner.php"; ?>
</body>
</html>
