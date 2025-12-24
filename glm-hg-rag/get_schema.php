<?php
require_once 'auth.php';

// Check if user is logged in
if(!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'User must be logged in']);
    exit();
}

// Get JSON data
$json = file_get_contents('php://input');
$data = json_decode($json, true);

// Validate input
if (!isset($data['host']) || !isset($data['dbname']) || !isset($data['username'])) {
    echo json_encode(['success' => false, 'error' => 'Missing required parameters']);
    exit();
}

try {
    // Create database ingestor
    require_once 'DatabaseIngestor.php';
    $dbIngestor = new DatabaseIngestor(
        $data['host'], 
        $data['dbname'], 
        $data['username'], 
        $data['password'] ?? ''
    );
    
    // Get database schema
    $tables = $dbIngestor->getSchema();
    
    echo json_encode(['success' => true, 'tables' => $tables]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>