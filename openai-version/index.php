<!DOCTYPE html>
<html>
<head>
    <title>Laravel RAG Assistant - OpenAI</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
        .question { width: 100%; padding: 10px; margin-bottom: 10px; }
        .submit { padding: 10px 20px; background: #007bff; color: white; border: none; cursor: pointer; }
        .answer { background: #f8f9fa; padding: 15px; border-radius: 5px; margin-top: 20px; white-space: pre-wrap; }
        .nav { margin-bottom: 20px; }
        .nav a { margin-right: 15px; text-decoration: none; color: #007bff; }
    </style>
</head>
<body>
    <div class="nav">
        <a href="../index.php">← Back to Selection</a>
    </div>
    
    <h1>Laravel RAG Assistant - OpenAI</h1>
    
    <form method="post">
        <input type="text" name="question" class="question" placeholder="Ask a question about Laravel..." required>
        <button type="submit" class="submit">Ask</button>
    </form>
    
    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require '../vendor/autoload.php';
        
        // Load environment variables from .env file
        $envFile = __DIR__ . '/../.env';
        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (strpos($line, '=') !== false) {
                    list($key, $value) = explode('=', $line, 2);
                    $_ENV[$key] = $value;
                    putenv("$key=$value");
                }
            }
        }
        
        require './OpenAIBot.php';
        
        $question = $_POST['question'];
        
        // Create RAG instance (reuses existing vector store)
        $openaiBot = OpenAIBot::make();
        
        try {
            // Use the correct method: chat()
            $response = $openaiBot->chat(new \NeuronAI\Chat\Messages\UserMessage($question));
            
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
