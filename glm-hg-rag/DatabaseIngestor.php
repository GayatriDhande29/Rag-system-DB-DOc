<?php
class DatabaseIngestor {
    private $host;
    private $dbname;
    private $username;
    private $password;
    private $pdo;
    
    public function __construct($host, $dbname, $username, $password) {
        $this->host = $host;
        $this->dbname = $dbname;
        $this->username = $username;
        $this->password = $password;
        
        try {
            $this->pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            throw new Exception("Connection failed: " . $e->getMessage());
        }
    }
    
    public function executeQuery($query) {
        // Validate that it's a SELECT query for security
        $trimmedQuery = trim($query);
        if (stripos($trimmedQuery, 'SELECT') !== 0) {
            throw new Exception("Only SELECT queries are allowed for security reasons");
        }
        
        try {
            $stmt = $this->pdo->query($query);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Query failed: " . $e->getMessage());
        }
    }
    
    public function getAllTableNames() {
        $tables = [];
        $stmt = $this->pdo->query("SHOW TABLES");
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            $tables[] = $row[0];
        }
        return $tables;
    }
    
    public function getTableSchema($tableName) {
        $columns = [];
        $stmt = $this->pdo->query("SHOW COLUMNS FROM `$tableName`");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $columns[] = [
                'name' => $row['Field'],
                'type' => $row['Type'],
                'null' => $row['Null'],
                'key' => $row['Key'],
                'default' => $row['Default'],
                'extra' => $row['Extra']
            ];
        }
        return $columns;
    }
    
    public function convertRowToText($row) {
        $text = "";
        foreach ($row as $key => $value) {
            if ($value !== null && $value !== '') {
                // Format each key-value pair
                $text .= ucfirst(str_replace('_', ' ', $key)) . ": " . $value . "\n";
            }
        }
        return $text;
    }
}
?>