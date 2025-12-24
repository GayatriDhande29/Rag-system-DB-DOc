<?php
require './vendor/autoload.php';
require './RobertitoBot.php';

use NeuronAI\Chat\Messages\UserMessage;

// Create RAG instance (reuses existing vector store)
$robertito = RobertitoBot::make();

// Get user input
echo "Ask a question about Laravel (or type 'exit' to quit):\n";
while (true) {
    echo "> ";
    $question = trim(fgets(STDIN));
    
    if (strtolower($question) === 'exit') {
        break;
    }
    
    if (empty($question)) {
        continue;
    }
    
    try {
        // Use the correct method: chat()
        $response = $robertito->chat(new UserMessage($question));
        
        echo "\nAnswer: " . $response->getContent() . "\n\n";
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
}