
<?php

session_start();

require_once __DIR__ . '/config/db.php';

$error = '';

if (!empty($_SESSION['user_id'])) {
    header('Location: index.html');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($username) ||
        !is_string($password) ||
        !is_string($token)
    ) {

        $error = 'Invalid request.';

    } elseif (!hash_equals($_SESSION['csrf_token'], $token)) {

        $error = 'Invalid request. Please try again.';

    } elseif (
        trim($username) === '' ||
        $password === '' ||
        strlen($username) > 50 ||
        strlen($password) > 72
    ) {

        $error = 'Please enter a valid username and password.';

    } else {

        $username = trim($username);

        try {

            $pdo = getDatabaseConnection();

            $statement = $pdo->prepare(
                'SELECT id, username, password_hash
                 FROM users
                 WHERE username = ?'
            );

            $statement->execute([$username]);

            $user = $statement->fetch();

            if (
                $user &&
                password_verify(
                    $password,
                    $user['password_hash']
                )
            ) {

                // Prevent session fixation

                session_regenerate_id(true);

                // Store authenticated user information

                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['username'] = $user['username'];

                $_SESSION['csrf_token'] =
                    bin2hex(random_bytes(32));

                // Redirect to game

                header('Location: index.html');

                exit;

            } else {

                $error = 'Invalid username or password.';

            }

        } catch (Throwable $exception) {

            error_log($exception->getMessage());

            $error = 'Login unavailable. Please try again later.';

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

    <title>Login | Santa's Workshop</title>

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
            margin-top: 20px;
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
            margin-top: 15px;
        }

        .success-message {
            background: #dcfce7;
            color: #166534;
            padding: 12px;
            border-radius: 8px;
            margin-top: 15px;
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

    <p>Welcome back to the North Pole!</p>

</header>

<main>

    <section class="auth-container">

        <h2>🎄 Player Login</h2>

        <p>Log in to continue your Christmas adventure.</p>

        <?php if (isset($_GET['registered'])): ?>

            <div class="success-message" role="status">

                Account created successfully!
                Please log in.

            </div>

        <?php endif; ?>

        <?php if ($error !== ''): ?>

            <div class="error-message" role="alert">

                <?= htmlspecialchars(
                    $error,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>

            </div>

        <?php endif; ?>

        <form method="POST" class="auth-form">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars(
                       $_SESSION['csrf_token'],
                       ENT_QUOTES,
                       'UTF-8'
                   ) ?>">

            <label for="username">Username</label>

            <input type="text"
                   id="username"
                   name="username"
                   maxlength="50"
                   autocomplete="username"
                   required>

            <label for="password">Password</label>

            <input type="password"
                   id="password"
                   name="password"
                   maxlength="72"
                   autocomplete="current-password"
                   required>

            <button type="submit">

                🎅 Log In

            </button>

        </form>

        <div class="auth-links">

            <p>
                Don't have an account?
                <a href="register.php">Register Here</a>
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
