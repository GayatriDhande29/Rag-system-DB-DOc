<?php
class Database {
    private $host = '127.0.0.1:3307';
    private $db_name = 'company_catalog';
    private $username = 'root';
    private $password = ''; // Add your MySQL root password here
    public $conn;

    public function __construct($host = null, $dbname = null, $username = null, $password = null) {
        // Use provided values or defaults
        $this->host = $host ?? $this->host;
        $this->db_name = $dbname ?? $this->db_name;
        $this->username = $username ?? $this->username;
        $this->password = $password ?? $this->password;
    }

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
            $this->conn->exec("set names utf8");
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }
        return $this->conn;
    }
    
    // Static method to test connection
    public static function testConnection($host, $username, $password) {
        try {
            $pdo = new PDO("mysql:host=$host", $username, $password);
            return ["success" => true, "message" => "Connection successful"];
        } catch(PDOException $e) {
            return ["success" => false, "message" => $e->getMessage()];
        }
    }
    
    // Add getter methods
    public function getHost() {
        return $this->host;
    }
    
    public function getDbName() {
        return $this->db_name;
    }
    
    public function getUsername() {
        return $this->username;
    }
    
    public function getPassword() {
        return $this->password;
    }
}
?>