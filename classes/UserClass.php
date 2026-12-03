<?php
require_once __DIR__ . '/../core/db_class.php';

class UserClass extends Database
{
    public function emailExists($email)
    {
        $sql = "SELECT user_id FROM users WHERE email = ?";
        return !empty($this->fetchOne($sql, [$email]));
    }

    // Returns the new user_id, or false on failure
    public function addUser($name, $email, $pass, $phone, $country, $city, $address)
    {
        $hash = password_hash($pass, PASSWORD_BCRYPT);

        $sql = "INSERT INTO users (full_name, email, password_hash, phone, country, city, address_line, user_role)
                VALUES (?, ?, ?, ?, ?, ?, ?, 2)";

        try {
            $ok = $this->execute($sql, [$name, $email, $hash, $phone, $country, $city, $address]);
            return $ok ? (int)$this->conn->lastInsertId() : false;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function getUserByEmail($email)
    {
        $sql = "SELECT user_id, full_name, email, password_hash, user_role, is_active
                FROM users WHERE email = ?";
        return $this->fetchOne($sql, [$email]);
    }
}