<?php
require_once __DIR__ . '/../classes/UserClass.php';

class UserController
{
    private $user;

    public function __construct()
    {
        $this->user = new UserClass();
    }

    public function register($data)
    {
        if ($this->user->emailExists($data['email'])) {
            return ['success' => false, 'error' => 'That email is already registered.'];
        }

        $userId = $this->user->addUser(
            $data['name'], $data['email'], $data['pass'],
            $data['phone'], $data['country'], $data['city'], $data['address']
        );

        if ($userId) {
            return ['success' => true, 'user_id' => $userId];
        }

        return ['success' => false, 'error' => 'Registration failed. Please try again.'];
    }

    public function login($email, $password)
    {
        $user = $this->user->getUserByEmail($email);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return ['success' => false, 'error' => 'Invalid email or password.'];
        }

        if (isset($user['is_active']) && (int)$user['is_active'] !== 1) {
            return ['success' => false, 'error' => 'This account is inactive. Please contact support.'];
        }

        return ['success' => true, 'user' => $user];
    }

    public function getUserByEmail($email)
    {
        return $this->user->getUserByEmail($email);
    }
}