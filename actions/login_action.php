
/*
    AI Contribution : 10%
    Indivual Contribution : 90%

    AI-Assisted Sections:
    - Session management error fixes

    Individual Contribution:
    - Login form HTML structure, error/success message handling, and form submission routing.
    -Session management and redirection logic for logged-in users.


*/
<?php
// Load core helpers and the user controller
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/UserController.php';

// Send visitors back to the login page if they didn't submit the form via POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/views/login.php');
}

// Clean up the email input and grab the raw password
$email    = trim(strip_tags($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';

// Save the typed email so I can refill it if login fails
$_SESSION['old_login'] = ['email' => $email];

// Helper to store an error message and redirect back to the login form
function login_fail($message)
{
    $_SESSION['error'] = $message;
    redirect(BASE_URL . '/views/login.php');
}

// Make sure both fields were filled out
if ($email === '' || $password === '') {
    login_fail('Email and password are required.');
}

// Check that the email looks like a valid address
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    login_fail('Enter a valid email address.');
}

// Run the login check through UserController
$controller = new UserController();
$result = $controller->login($email, $password);

// Bounce back with the error if authentication failed
if (!$result['success']) {
    login_fail($result['error']);
}

$user = $result['user'];

// Clear saved form input and refresh the session ID after logging in
unset($_SESSION['old_login']);
session_regenerate_id(true);

// Store the logged-in user's details in the session
$_SESSION['user_id']    = (int)$user['user_id'];
$_SESSION['user_name']  = $user['full_name'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_role']  = (int)$user['user_role'];
$_SESSION['success']    = 'Welcome back, ' . $user['full_name'] . '!';

// Send the user where they were heading before login, or default to home
$nextUrl = $_SESSION['redirect_after_login'] ?? (BASE_URL . '/index.php');
unset($_SESSION['redirect_after_login']);

redirect($nextUrl);