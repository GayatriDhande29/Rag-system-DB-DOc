<!DOCTYPE html>
<html>
<head>
    <title>Laravel RAG Assistant - GLM</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
        .question { width: 100%; padding: 10px; margin-bottom: 10px; }
        .submit { padding: 10px 20px; background: #007bff; color: white; border: none; cursor: pointer; }
        .answer { background: #f8f9fa; padding: 15px; border-radius: 5px; margin-top: 20px; white-space: pre-wrap; }
        .nav { margin-bottom: 20px; }
        .nav a { margin-right: 15px; text-decoration: none; color: #007bff; }
        .loading { display: none; margin-top: 10px; color: #666; }
        .error { color: red; margin-top: 10px; }
        .success { color: green; margin-top: 10px; }
        .info { background: #e7f3fe; padding: 10px; border-radius: 5px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="nav">
        <a href="../index.php">← Back to Selection</a>
    </div>
    
    <h1>Laravel RAG Assistant - GLM-3-Turbo</h1>
    
    <div class="info">
        <strong>System Status:</strong> 
        <?php
        $vectorStoreFiles = glob(__DIR__ . '/../laravel-doc-glm*');
        if (empty($vectorStoreFiles)) {
            echo '<span style="color: red;">Vector store not found. Please run the ingestion script first.</span>';
        } else {
            $totalSize = 0;
            foreach ($vectorStoreFiles as $file) {
                $totalSize += filesize($file);
            }
            echo '<span style="color: green;">Ready</span> - Vector store contains ' . count($vectorStoreFiles) . ' file(s) totaling ' . round($totalSize / 1024 / 1024, 2) . ' MB';
        }
        ?>
    </div>
    
    <form method="post" id="questionForm">
        <input type="text" name="question" class="question" placeholder="Ask a question about Laravel..." required>
        <button type="submit" class="submit">Ask</button>
    </form>
    
    <div class="loading" id="loading">Processing your question...</div>
    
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
        
        require './GLMBot.php';
        
        $question = $_POST['question'];
        
        try {
            // Create RAG instance (reuses existing vector store)
            $glmBot = GLMBot::make();
            
            // Check if the vector store exists and has documents
            $vectorStoreFiles = glob(__DIR__ . '/../laravel-doc-glm*');
            if (empty($vectorStoreFiles)) {
                throw new Exception("No vector store found. Please run the ingestion script first.");
            }
            
            // Use the correct method: chat()
            $response = $glmBot->chat(new \NeuronAI\Chat\Messages\UserMessage($question));
            
            // Get the content using the getContent() method instead of accessing the property directly
            $content = method_exists($response, 'getContent') ? $response->getContent() : $response->content;
            
            // The response is now a Message object, so we can get the content directly
            echo '<div class="answer"><strong>Answer:</strong><br>' . htmlspecialchars($content) . '</div>';
        } catch (Exception $e) {
            echo '<div class="error">Error: ' . $e->getMessage() . '</div>';
            
            // Check if it's a connection issue
            if (strpos($e->getMessage(), 'Could not resolve host') !== false || 
                strpos($e->getMessage(), 'Connection timed out') !== false ||
                strpos($e->getMessage(), 'SSL connection timeout') !== false) {
                echo '<div class="error">There seems to be a connectivity issue with the GLM API. Please check your internet connection and try again.</div>';
            }
            
            echo '<div class="error">If the problem persists, you may need to <a href="cli_ingest_glm.php">re-ingest the documents</a>.</div>';
        }
    }
    ?>
    
    <div style="margin-top: 30px;">
        <h3>Admin:</h3>
        <p><a href="cli_ingest_glm.php">Re-ingest Documents</a></p>
    </div>
    
    <script>
        document.getElementById('questionForm').addEventListener('submit', function() {
            document.getElementById('loading').style.display = 'block';
        });
    </script>
</body>
</html>