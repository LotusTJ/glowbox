
**
 * AI Contribution : approx 30%
    Individual Contribution : approx 70%

    AI-Assisted Sections: 
    CSRF token generation and verification, whitespace and HTML tag stripping, session management, and URL resolution.
     
 */
<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

// Automatically resolve BASE_URL for both local XAMPP and the live server
if (!defined('BASE_URL')) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $basePath = preg_replace('#/(views|actions)(/admin|/layout)?$#', '', $scriptDir);
    define('BASE_URL', rtrim($protocol . '://' . $host . $basePath, '/'));
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

function is_logged_in()
{
    return !empty($_SESSION['user_id']);
}

function is_admin()
{
    return is_logged_in() && (($_SESSION['role'] ?? '') === 'admin');
}

function require_login()
{
    if (!is_logged_in()) {
        $_SESSION['error'] = 'Please log in to continue.';
        redirect(BASE_URL . '/views/login.php');
    }
}

function require_admin()
{
    if (!is_admin()) {
        $_SESSION['error'] = 'Administrator access required.';
        redirect(BASE_URL . '/index.php');
    }
}


function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Trim whitespace and strip HTML tags from incoming input.
 */
function clean_input($value)
{
    return trim(strip_tags((string)($value ?? '')));
}

/**
 * Generate or return the current session CSRF token.
 */
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf()
{
    $posted = (string)($_POST['csrf_token'] ?? '');
    $stored = (string)($_SESSION['csrf_token'] ?? '');
    if ($posted === '' || $stored === '' || !hash_equals($stored, $posted)) {
        throw new RuntimeException('Invalid or expired security token. Please refresh and try again.');
    }
}