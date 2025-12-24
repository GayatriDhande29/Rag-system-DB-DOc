<?php
require_once 'Database.php';
require_once 'DatabaseIngestor.php';

try {
    $db = new Database();
    $dbIngestor = new DatabaseIngestor(
        $db->getHost(),
        $db->getDbName(),
        $db->getUsername(),
        $db->getPassword()
    );
    
    // Test getting all table names
    $tables = $dbIngestor->getAllTableNames();
    echo "Database tables: " . implode(", ", $tables) . "<br>";
    
    // Test getting table schema
    if (in_array('products', $tables)) {
        $schema = $dbIngestor->getTableSchema('products');
        echo "Products table schema:<br>";
        echo "<pre>";
        print_r($schema);
        echo "</pre>";
    }
    
    // Test executing a query
    if (in_array('products', $tables)) {
        $result = $dbIngestor->executeQuery("SELECT COUNT(*) as count FROM products");
        echo "Count query result:<br>";
        echo "<pre>";
        print_r($result);
        echo "</pre>";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
    echo "<pre>";
    echo $e->getTraceAsString();
    echo "</pre>";
}
?>