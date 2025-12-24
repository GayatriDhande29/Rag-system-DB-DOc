<!DOCTYPE html>
<html>
<head>
    <title>Laravel RAG Assistant - Ollama</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
        .question { width: 100%; padding: 10px; margin-bottom: 10px; }
        .submit { padding: 10px 20px; background: #28a745; color: white; border: none; cursor: pointer; }
        .answer { background: #f8f9fa; padding: 15px; border-radius: 5px; margin-top: 20px; white-space: pre-wrap; }
        .nav { margin-bottom: 20px; }
        .nav a { margin-right: 15px; text-decoration: none; color: #28a745; }
    </style>
</head>
<body>
    <div class="nav">
        <a href="../index.php">← Back to Selection</a>
    </div>
    
    <h1>Laravel RAG Assistant - Ollama</h1>
    
    <form method="post">
        <input type="text" name="question" class="question" placeholder="Ask a question about Laravel..." required>
        <button type="submit" class="submit">Ask</button>
    </form>
    
    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require '../vendor/autoload.php';
        require './RobertitoBot.php';
        
        $question = $_POST['question'];
        
        // Create RAG instance (reuses existing vector store)
        $robertito = RobertitoBot::make();
        
        try {
            // Use the correct method: chat()
            $response = $robertito->chat(new \NeuronAI\Chat\Messages\UserMessage($question));
            
            echo '<div class="answer"><strong>Answer:</strong><br>' . htmlspecialchars($response->getContent()) . '</div>';
        } catch (Exception $e) {
            echo '<div style="color: red;">Error: ' . $e->getMessage() . '</div>';
        }
    }
    ?>
    
    <div style="margin-top: 30px;">
        <h3>Admin:</h3>
        <p><a href="cli_ingest.php">Re-ingest Documents</a></p>
    </div>
</body>
</html>