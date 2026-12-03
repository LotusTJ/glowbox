<?php
if ($_SERVER['HTTP_HOST'] === 'localhost') {
    define('BASE_URL', '/glowbox');
} else {
    // adjust TO LIVE SERVER URL LATER, DON'T FORGET!!!!!!!!!
    define('BASE_URL', '/~oghenetejiri.etireri/ecommerce-labs/glowbox');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('UTC');

function get_ip()
{
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
}

function redirect($url)
{
    header("Location: " . $url);
    exit();
}

function is_logged_in()
{
    return isset($_SESSION['user_id']);
}

function is_admin()
{
    return isset($_SESSION['user_role']) && (int)$_SESSION['user_role'] === 1;
}

function require_login()
{
    if (!is_logged_in()) {
        redirect(BASE_URL . '/views/login.php');
    }
}

function require_admin()
{
    if (!is_admin()) {
        $_SESSION['error'] = 'You do not have permission to access this page.';
        redirect(BASE_URL . '/index.php');
    }
}