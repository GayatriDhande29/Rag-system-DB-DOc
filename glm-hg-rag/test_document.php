<?php
require_once 'GLMRAGSystem.php';

// Use your config file
$config = require 'config.php';
$rag = new GLMRAGSystem($config['api_key']);

try {
    // Create a simple test document
    $testContent = "Artificial intelligence is a branch of computer science that aims to create intelligent machines. AI systems can be categorized into narrow AI and general AI. Narrow AI is designed for specific tasks, while general AI aims to have human-like intelligence across a wide range of domains.";
    $testFile = __DIR__ . '/test_document.txt';
    
    // Write the test content to a file
    file_put_contents($testFile, $testContent);
    
    // Test document ingestion
    $result = $rag->ingestDocument($testFile, "Test Document");
    echo "Document ingestion result: " . $result . "<br>";
    
    // Test query
    $answer = $rag->query("What is artificial intelligence?");
    echo "Query answer: " . $answer . "<br>";
    
    // Clean up
    unlink($testFile);
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
    echo "<pre>";
    echo $e->getTraceAsString();
    echo "</pre>";
}
?><?php
require_once 'GLMRAGSystem.php';

// Use your config file
$config = require 'config.php';
$rag = new GLMRAGSystem($config['api_key']);

try {
    // Create a simple test document
    $testContent = "Artificial intelligence is a branch of computer science that aims to create intelligent machines. AI systems can be categorized into narrow AI and general AI. Narrow AI is designed for specific tasks, while general AI aims to have human-like intelligence across a wide range of domains.";
    $testFile = __DIR__ . '/test_document.txt';
    
    // Write the test content to a file
    file_put_contents($testFile, $testContent);
    
    // Test document ingestion
    $result = $rag->ingestDocument($testFile, "Test Document");
    echo "Document ingestion result: " . $result . "<br>";
    
    // Test query
    $answer = $rag->query("What is artificial intelligence?");
    echo "Query answer: " . $answer . "<br>";
    
    // Clean up
    unlink($testFile);
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
    echo "<pre>";
    echo $e->getTraceAsString();
    echo "</pre>";
}
?>