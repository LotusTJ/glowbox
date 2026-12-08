<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/UserController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/views/register.php');
}

$name     = trim(strip_tags($_POST['full_name'] ?? ''));
$email    = trim(strip_tags($_POST['email'] ?? ''));
$pass     = $_POST['password'] ?? '';
$confirm  = $_POST['confirm_password'] ?? '';
$phone    = trim(strip_tags($_POST['phone'] ?? ''));
$country = 'Ghana';
$city    = 'Accra';
$address  = trim(strip_tags($_POST['address_line'] ?? ''));

// Keep what's typed so the form can be refilled
$_SESSION['old'] = [
    'full_name' => $name, 'email' => $email, 'phone' => $phone,
    'address_line' => $address,
];

function register_fail($message)
{
    $_SESSION['error'] = $message;
    redirect(BASE_URL . '/views/register.php');
}
// Validate inputs

if ($name === '' || $email === '' || $pass === '' || $phone === '' || $address === '') {
    register_fail('All fields are required.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    register_fail('Invalid email format.');
}
if (strlen($name) > 100 || strlen($email) > 100 || strlen($phone) > 20 || strlen($address) > 150) {
    register_fail('One or more fields exceed the maximum length.');
}
// Validate phone number format (allowing digits, spaces, +, and -)
if (!preg_match('/^[0-9+\-\s]{7,15}$/', $phone)) {
    register_fail('Enter a valid phone number (7-15 digits; + - and spaces allowed).');
}

if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/', $pass)) {
    register_fail('Password must be at least 8 characters with an uppercase letter, a lowercase letter, a number and a special character.');
}

if ($pass !== $confirm) {
    register_fail('Passwords do not match.');
}
// Attempt to register the user
$controller = new UserController();
$result = $controller->register([
    'name' => $name, 'email' => $email, 'pass' => $pass, 'phone' => $phone,
    'country' => $country, 'city' => $city, 'address' => $address,
]);

if (!$result['success']) {
    register_fail($result['error']);
}

// Success: log the new user in
unset($_SESSION['old']);
session_regenerate_id(true);
$_SESSION['user_id']    = $result['user_id'];
$_SESSION['user_name']  = $name;
$_SESSION['user_email'] = $email;
$_SESSION['user_role']  = 2;
$_SESSION['success']    = 'Welcome to GlowBox, ' . $name . '!';

redirect(BASE_URL . '/index.php');