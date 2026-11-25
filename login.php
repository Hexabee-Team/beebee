
<?php
require_once __DIR__ . '/includes/auth.php';

/* už prihlásený používateľ nemá čo robiť na prihlasovaní */
if (current_user_id() !== null) {
    redirect('index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > EMAIL_MAX_LENGTH) {
        $error = 'Please enter a valid email address.';
    } else {
        // Nájdenie používateľa podľa e-mailu
        $stmt = $pdo->prepare(
            'SELECT id, name, password_hash FROM users WHERE email = :email'
        );

        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        // Overenie hesla
        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);

            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_name'] = $user['name'];

            header('Location: index.php');
            exit;
        } else {
            $error = 'Incorrect email or password.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in | Hexabee</title>
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>

    <section id="ContainerStartText">
        <img src="assets/logo.png" alt="Hexabee logo">
        <h1>Hexabee</h1>

        <span>Build together.</span>
        <span>Get things done.</span>

        <p>
            Organize your teams, manage projects and turn ideas into progress.
        </p>
    </section>

    <section id="ContainerRegister">

        <section id="ContainerChoose">
            <a href="login.php" class="BoxChoose active">Sign in</a>
            <a href="register.php" class="BoxChoose">Sign up</a>
        </section>

        <h1>Welcome back!</h1>
        <p>Log in to your Hexabee account.</p>

        <?php if ($error !== ''): ?>
            <section id="ErrorMessage" role="alert">
                <p><?= htmlspecialchars($error) ?></p>
            </section>
        <?php endif; ?>

        <form method="POST" action="login.php">

            <label for="email">Email</label>
            <input
                type="email"
                id="email"
                name="email"
                maxlength="37"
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

            <button type="submit">Log in →</button>

        </form>

    </section>

</body>
</html>
