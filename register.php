
<?php
require_once __DIR__ . '/includes/auth.php';

/* už prihlásený používateľ sa nemá registrovať znova */
if (current_user_id() !== null) {
    redirect('index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($name === '' || $email === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } elseif (mb_strlen($name) > 100) {
        $error = 'Name is too long (max 100 characters).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($email) > EMAIL_MAX_LENGTH) {
        $error = 'Email can have at most ' . EMAIL_MAX_LENGTH . ' characters.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must contain at least 8 characters.';
    } elseif (strlen($password) > 72) {
        $error = 'Password can have at most 72 characters.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        // Kontrola, či je e-mail už zaregistrovaný
        $check = $pdo->prepare(
            'SELECT id FROM users WHERE email = :email'
        );
        $check->execute(['email' => $email]);

        if ($check->fetch()) {
            $error = 'This email is already registered.';
        } else {
            // Zahashovanie hesla pred uložením
            $passwordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            try {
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
            } catch (PDOException $e) {
                // e-mail sa medzitým zaregistroval (UNIQUE), alebo iná chyba databázy
                if ($e->getCode() === '23000') {
                    $error = 'This email is already registered.';
                } else {
                    error_log($e->getMessage());
                    $error = 'Registration failed. Please try again.';
                }
            }

        }

        if ($error === '') {

            // Prihlásenie používateľa po registrácii
            session_regenerate_id(true);

            $_SESSION['user_id'] = (int) $pdo->lastInsertId();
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
    <section id="ContainerStartText">
        <img src="assets/logo.png" alt="logo.icon">
        <h1>Hexabee</h1>
        <br>
        <span>Build together.</span>
        <span>Get things done.</span>
        <p>Organize your teams, manage projects and turn ideas into progress.</p>
    </section>

    <section id="ContainerRegister">
        <section id="ContainerChoose">
            <a href="login.php" class="BoxChoose">Sign in</a>
            <a href="register.php" class="BoxChoose active">Sign up</a>
        </section>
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

            <label for="confirm_password">Confirm password</label>
            <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                required
            >

            <button type="submit">Create account</button>
        </form>
    </section>

</body>
</html>
