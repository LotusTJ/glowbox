<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../core/db_class.php';
require_once __DIR__ . '/../../classes/UserClass.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/views/admin/register.php');
}

$fullName    = trim(strip_tags($_POST['full_name'] ?? ''));
$email       = trim(strip_tags($_POST['email'] ?? ''));
$phone       = trim(strip_tags($_POST['phone'] ?? ''));
$password    = $_POST['password'] ?? '';
$confirmPass = $_POST['confirm_password'] ?? '';

$_SESSION['old_admin_register'] = [
    'full_name' => $fullName,
    'email'     => $email,
    'phone'     => $phone,
];

function admin_register_fail($message)
{
    $_SESSION['error'] = $message;
    redirect(BASE_URL . '/views/admin/register.php');
}

if ($fullName === '' || $email === '' || $password === '') {
    admin_register_fail('Full name, email, and password are required.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    admin_register_fail('Enter a valid email address.');
}

if (strlen($password) < 8) {
    admin_register_fail('Password must be at least 8 characters long.');
}

if ($password !== $confirmPass) {
    admin_register_fail('Passwords do not match.');
}

$userClass = new UserClass();
if ($userClass->emailExists($email)) {
    admin_register_fail('That email is already registered.');
}

class AdminRegisterModel extends Database
{
    public function createAdmin($fullName, $email, $passwordHash, $phone)
    {
        $sql = "INSERT INTO users (full_name, email, password_hash, phone, user_role, is_active)
                VALUES (?, ?, ?, ?, 1, 1)";
        $params = [
            $fullName,
            $email,
            $passwordHash,
            $phone,
        ];

        if (method_exists($this, 'execute')) {
            $this->execute($sql, $params);
        } elseif (method_exists($this, 'query')) {
            $this->query($sql, $params);
        } elseif (property_exists($this, 'conn') && $this->conn instanceof PDO) {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
        } elseif (property_exists($this, 'pdo') && $this->pdo instanceof PDO) {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
        } else {
            throw new RuntimeException('No compatible database query method found on Database class.');
        }

        if (property_exists($this, 'conn') && $this->conn instanceof PDO) {
            return (int)$this->conn->lastInsertId();
        }
        if (property_exists($this, 'pdo') && $this->pdo instanceof PDO) {
            return (int)$this->pdo->lastInsertId();
        }

        return 0;
    }
}

try {
    $model = new AdminRegisterModel();
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $newAdminId = $model->createAdmin($fullName, $email, $passwordHash, $phone);

    unset($_SESSION['old_admin_register']);
    session_regenerate_id(true);
    $_SESSION['user_id']    = $newAdminId;
    $_SESSION['user_name']  = $fullName;
    $_SESSION['user_email'] = $email;
    $_SESSION['user_role']  = 1;
    $_SESSION['success']    = 'Admin account created. Welcome to GlowBox Admin, ' . $fullName . '!';

    redirect(BASE_URL . '/views/admin/dashboard.php');
} catch (Throwable $e) {
    admin_register_fail('Admin registration failed: ' . $e->getMessage());
}