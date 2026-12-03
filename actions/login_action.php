<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/UserController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/views/login.php');
}

$email    = trim(strip_tags($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';

$_SESSION['old_login'] = ['email' => $email];

function login_fail($message)
{
    $_SESSION['error'] = $message;
    redirect(BASE_URL . '/views/login.php');
}

if ($email === '' || $password === '') {
    login_fail('Email and password are required.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    login_fail('Enter a valid email address.');
}

$controller = new UserController();
$result = $controller->login($email, $password);

if (!$result['success']) {
    login_fail($result['error']);
}

$user = $result['user'];

unset($_SESSION['old_login']);
session_regenerate_id(true);
$_SESSION['user_id']    = (int)$user['user_id'];
$_SESSION['user_name']  = $user['full_name'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_role']  = (int)$user['user_role'];
$_SESSION['success']    = 'Welcome back, ' . $user['full_name'] . '!';

$nextUrl = $_SESSION['redirect_after_login'] ?? (BASE_URL . '/index.php');
unset($_SESSION['redirect_after_login']);

redirect($nextUrl);