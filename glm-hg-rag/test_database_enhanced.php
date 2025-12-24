<?php
require_once 'GLMRAGSystem.php';

// Use a hardcoded API key for testing
$apiKey = '3a2dd3cf93a640799cf03c0db71af090.8zBzCDSRru7gnjxL';
$rag = new GLMRAGSystem($apiKey);

try {
    // Test various database-related questions
    $questions = [
        "what is in tags table and which is primary key in it ?",
        "Describe the products table",
        "Show me data from the products table",
        "What is in the products table?",
       
    ];
    
    foreach ($questions as $question) {
        echo "<h3>Question: " . htmlspecialchars($question) . "</h3>";
        
        $answer = $rag->query($question);
        echo "<p>Answer: " . nl2br(htmlspecialchars($answer)) . "</p>";
        echo "<hr>";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
    echo "<pre>";
    echo $e->getTraceAsString();
    echo "</pre>";
}
?>