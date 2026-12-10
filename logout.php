
<?php

// Santa's Christmas Workshop
// Secure Logout System

session_start();

// Only allow POST requests

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');

}

// Validate CSRF token

$token = $_POST['csrf_token'] ?? '';

if (
    !is_string($token) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {

    http_response_code(403);
    exit('Invalid logout request.');

}

// Clear session variables

$_SESSION = [];

// Remove session cookie

if (ini_get('session.use_cookies')) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );

}

// Destroy the session

session_destroy();

// Redirect to login page

header('Location: login.php');

exit;
