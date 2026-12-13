<?php
require_once __DIR__ . '/../core/core.php';

$_SESSION = [];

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

session_destroy();
// Start a new session to set the logout success message
session_start();
$_SESSION['success'] = 'You have been logged out.';

redirect(BASE_URL . '/index.php');