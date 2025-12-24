<?php
// Test embedding generation directly
require_once 'GLMRAGSystem.php';

// Replace with your actual API key
$apiKey = "3a2dd3cf93a640799cf03c0db71af090.8zBzCDSRru7gnjxL";

$rag = new GLMRAGSystem($apiKey);

try {
    // Test the general query method
    $answer = $rag->generalQuery("What is artificial intelligence?");
    echo "API connection test: " . $answer;
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>