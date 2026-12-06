<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/UserController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/views/admin/login.php');
}

$email    = trim(strip_tags($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';

$_SESSION['old_admin_login'] = ['email' => $email];

function admin_login_fail($message)
{
    $_SESSION['error'] = $message;
    redirect(BASE_URL . '/views/admin/login.php');
}

if ($email === '' || $password === '') {
    admin_login_fail('Admin email and password are required.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    admin_login_fail('Enter a valid email address.');
}

$controller = new UserController();
$result = $controller->login($email, $password);

if (!$result['success']) {
    admin_login_fail($result['error']);
}

$user = $result['user'];

if ((int)($user['user_role'] ?? 0) !== 1) {
    admin_login_fail('This account does not have administrator privileges.');
}

unset($_SESSION['old_admin_login']);
session_regenerate_id(true);
$_SESSION['user_id']    = (int)$user['user_id'];
$_SESSION['user_name']  = $user['full_name'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_role']  = (int)$user['user_role'];
$_SESSION['success']    = 'Signed in to GlowBox Admin as ' . $user['full_name'] . '.';

redirect(BASE_URL . '/views/admin/dashboard.php');