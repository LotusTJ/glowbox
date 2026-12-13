**
 AI Contribution : 0%
    Individual Contribution : 100%

    AI-Assisted Sections: None, taken from previous lab. 
     
 */
<?php
require_once __DIR__ . '/db_cred.php';

class Database
{
    protected $conn;

    public function __construct()
    {
        try {
            $this->conn = new PDO(
                "mysql:host=" . SERVER . ";dbname=" . DATABASE . ";charset=utf8mb4",
                USERNAME,
                PASSWD
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }

    protected function fetchAll($sql, $params = [])
    {
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    protected function fetchOne($sql, $params = [])
    {
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    protected function execute($sql, $params = [])
    {
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($params);
    }
}