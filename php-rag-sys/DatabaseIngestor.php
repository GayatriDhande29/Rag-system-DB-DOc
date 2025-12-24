<?php
class DatabaseIngestor {
    private $conn;
    
    public function __construct($host, $dbname, $username, $password) {
        try {
            $this->conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }
    
    public function executeQuery($query) {
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Query execution failed: " . $e->getMessage());
        }
    }
    
    public function getAllTableNames() {
        try {
            $stmt = $this->conn->prepare("SHOW TABLES");
            $stmt->execute();
            $tables = [];
            while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
                $tables[] = $row[0];
            }
            return $tables;
        } catch (PDOException $e) {
            throw new Exception("Failed to get table names: " . $e->getMessage());
        }
    }
    
    public function getTableSchema($tableName) {
        try {
            $stmt = $this->conn->prepare("DESCRIBE `$tableName`");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Failed to get table schema: " . $e->getMessage());
        }
    }
    
    public function convertRowToText($row) {
        $text = "";
        foreach ($row as $key => $value) {
            if ($value !== null && $value !== '') {
                $text .= "$key: $value, ";
            }
        }
        return rtrim($text, ", ");
    }
}
?>