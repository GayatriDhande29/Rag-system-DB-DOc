<?php
require_once 'GLMRAGSystem.php';

$rag = new GLMRAGSystem('3a2dd3cf93a640799cf03c0db71af090.8zBzCDSRru7gnjxL');

// Get POST data
$postData = json_decode(file_get_contents('php://input'), true);
$tableName = $postData['table'] ?? '';

if (empty($tableName)) {
    echo json_encode(['success' => false, 'error' => 'Table name is required']);
    exit;
}

try {
    $schema = $rag->getTableSchema($tableName);
    
    if (empty($schema)) {
        echo json_encode(['success' => false, 'error' => 'Table not found']);
        exit;
    }
    
    echo json_encode([
        'success' => true,
        'table' => [
            'name' => $tableName
        ],
        'columns' => $schema
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>