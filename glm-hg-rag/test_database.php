<?php
require_once 'GLMRAGSystem.php';

// Replace with your actual API key
$apiKey = "3a2dd3cf93a640799cf03c0db71af090.8zBzCDSRru7gnjxL";
$rag = new GLMRAGSystem($apiKey);

try {
    // Test database table listing
    $tables = $rag->getDatabaseTables();
    echo "Database tables: " . implode(", ", $tables) . "<br>";
    
    // Test direct database query
    $answer = $rag->query("How many records are in the products table?");
    echo "Database query answer: " . $answer . "<br>";
    
    // Test another database query
    $answer = $rag->query("Describe the products table");
    echo "Table description: " . nl2br($answer) . "<br>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
    echo "<pre>";
    echo $e->getTraceAsString();
    echo "</pre>";
}
?>