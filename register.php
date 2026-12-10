
<?php

session_start();

require_once __DIR__ . '/config/db.php';

$error = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {

        $error = 'Invalid request. Please try again.';

    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {

        $error = 'Username must contain 3-20 letters, numbers or underscores.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {

        $error = 'Please enter a valid email address.';

    } elseif (strlen($password) < 8 || strlen($password) > 72) {

        $error = 'Password must contain between 8 and 72 bytes.';

    } elseif ($password !== $confirmPassword) {

        $error = 'Passwords do not match.';

    } else {

        $pdo = null;

        try {

            $pdo = getDatabaseConnection();

            $statement = $pdo->prepare(
                'SELECT id FROM users
                 WHERE username = ? OR email = ?'
            );

            $statement->execute([$username, $email]);

            if ($statement->fetch()) {

                $error = 'Username or email is already registered.';

            } else {

                $pdo->beginTransaction();

                // Securely hash the password

                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Create the user account

                $statement = $pdo->prepare(
                    'INSERT INTO users
                    (username, email, password_hash)
                    VALUES (?, ?, ?)'
                );

                $statement->execute([
                    $username,
                    $email,
                    $passwordHash
                ]);

                $userId = $pdo->lastInsertId();

                // Create the player profile

                $statement = $pdo->prepare(
                    'INSERT INTO profiles
                    (user_id, display_name)
                    VALUES (?, ?)'
                );

                $statement->execute([
                    $userId,
                    $username
                ]);

                // Create default player preferences

                $statement = $pdo->prepare(
                    'INSERT INTO preferences (user_id)
                     VALUES (?)'
                );

                $statement->execute([$userId]);

                $pdo->commit();

                // Redirect to login

                header('Location: login.php?registered=1');

                exit;

            }

        } catch (Throwable $exception) {

            if ($pdo && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($exception->getMessage());

            $error = 'Registration unavailable. Please try again later.';

        }

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Register | Santa's Workshop</title>

    <link rel="stylesheet" href="styles.css">

    <style>

        .auth-container {
            max-width: 450px;
            margin: 40px auto;
        }

        .auth-form {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .auth-form label {
            font-weight: bold;
        }

        .auth-form input {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 16px;
        }

        .auth-form button {
            background: var(--primary);
            color: white;
            padding: 14px;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
        }

        .auth-form button:hover {
            filter: brightness(1.2);
        }

        .error-message {
            background: #ffe4e4;
            color: #a31717;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .auth-links {
            margin-top: 20px;
            text-align: center;
        }

        .auth-links a {
            color: var(--primary);
            font-weight: bold;
        }

    </style>

</head>

<body>

<header>

    <h1>🎅 Santa's Christmas Workshop</h1>

    <p>Become an official member of Santa's team!</p>

</header>

<main>

    <section class="auth-container">

        <h2>🎁 Create Your Account</h2>

        <p>Register to save your Christmas adventure.</p>

        <?php if ($error !== ''): ?>

            <div class="error-message" role="alert">

                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>

            </div>

        <?php endif; ?>

        <form method="POST" class="auth-form">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <label for="username">Username</label>

            <input type="text"
                   id="username"
                   name="username"
                   minlength="3"
                   maxlength="20"
                   pattern="[a-zA-Z0-9_]{3,20}"
                   autocomplete="username"
                   required>

            <label for="email">Email Address</label>

            <input type="email"
                   id="email"
                   name="email"
                   maxlength="255"
                   autocomplete="email"
                   required>

            <label for="password">Password</label>

            <input type="password"
                   id="password"
                   name="password"
                   minlength="8"
                   maxlength="72"
                   autocomplete="new-password"
                   required>

            <label for="confirm_password">
                Confirm Password
            </label>

            <input type="password"
                   id="confirm_password"
                   name="confirm_password"
                   minlength="8"
                   maxlength="72"
                   autocomplete="new-password"
                   required>

            <button type="submit">

                🎄 Create Account

            </button>

        </form>

        <div class="auth-links">

            <p>
                Already have an account?
                <a href="login.php">Log In</a>
            </p>

            <p>
                <a href="index.html">Return to Game</a>
            </p>

        </div>

    </section>

</main>

<footer>

    <p>Santa's Christmas Workshop | Winter 2026</p>

</footer>

</body>

</html>
