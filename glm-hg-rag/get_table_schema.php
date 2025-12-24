<?php
// Initialize database connection
require_once 'Database.php';
require_once 'DatabaseIngestor.php';

header('Content-Type: application/json');

try {
    // Get JSON data from request
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);
    
    if (!isset($data['table'])) {
        throw new Exception('Table name not provided');
    }
    
    $tableName = $data['table'];
    
    // Create database connection
    $db = new Database();
    $dbIngestor = new DatabaseIngestor(
        $db->getHost(),
        $db->getDbName(),
        $db->getUsername(),
        $db->getPassword()
    );
    
    // Get table schema
    $schema = $dbIngestor->getTableSchema($tableName);
    
    echo json_encode([
        'success' => true,
        'table' => [
            'name' => $tableName
        ],
        'columns' => $schema
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>