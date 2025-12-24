<?php
// Simple test script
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
    
    // Test query
    $query = "SELECT * FROM products LIMIT 5";
    $rows = $dbIngestor->executeQuery($query);
    
    echo "Query returned " . count($rows) . " rows<br>";
    
    if (!empty($rows)) {
        echo "First row data:<br>";
        echo "<pre>";
        print_r($rows[0]);
        echo "</pre>";
        
        $text = $dbIngestor->convertRowToText($rows[0]);
        echo "Converted text:<br>";
        echo "<pre>" . htmlspecialchars($text) . "</pre>";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>