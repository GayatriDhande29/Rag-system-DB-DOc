<!DOCTYPE html>
<html>
<head>
    <title>Simple API Key Test</title>
</head>
<body>
    <h1>Simple API Key Test</h1>
    
    <?php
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
    
    $apiKey = getenv('OPENAI_API_KEY');
    
    echo "<h2>API Key Status</h2>";
    if ($apiKey) {
        echo "<p>✓ API key found: " . htmlspecialchars($apiKey) . "</p>";
    } else {
        echo "<p>✗ API key not found</p>";
    }
    
    if ($apiKey) {
        echo "<h2>Testing API Access</h2>";
        
        try {
            require '../vendor/autoload.php';
            
            // Test a simple API call to get models
            $client = new GuzzleHttp\Client([
                'base_uri' => 'https://api.openai.com/v1',
                'headers' => [
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type' => 'application/json',
                ],
            ]);
            
            $response = $client->get('models');
            $models = json_decode($response->getBody(), true);
            
            echo "<p>✓ API access successful</p>";
            echo "<p>Available models: " . count($models['data']) . "</p>";
            
            // Test a simple chat completion
            $chatResponse = $client->post('chat/completions', [
                'json' => [
                    'model' => 'gpt-3.5-turbo',
                    'messages' => [
                        ['role' => 'user', 'content' => 'Hello!'],
                    ],
                    'max_tokens' => 10,
                ],
            ]);
            
            $chatData = json_decode($chatResponse->getBody(), true);
            echo "<p>✓ Chat completion successful</p>";
            echo "<p>Response: " . htmlspecialchars($chatData['choices'][0]['message']['content']) . "</p>";
            
            // Test embeddings
            $embedResponse = $client->post('embeddings', [
                'json' => [
                    'model' => 'text-embedding-ada-002',
                    'input' => 'test',
                ],
            ]);
            
            $embedData = json_decode($embedResponse->getBody(), true);
            echo "<p>✓ Embeddings successful</p>";
            echo "<p>Embedding dimensions: " . count($embedData['data'][0]['embedding']) . "</p>";
            
        } catch (Exception $e) {
            echo "<p>✗ API access failed: " . $e->getMessage() . "</p>";
            
            if (method_exists($e, 'hasResponse') && $e->hasResponse()) {
                echo "<p>Status code: " . $e->getResponse()->getStatusCode() . "</p>";
                echo "<p>Response body: <pre>" . htmlspecialchars($e->getResponse()->getBody()) . "</pre></p>";
            }
        }
    }
    ?>
    
    <p><a href="index.php">Back to OpenAI Interface</a></p>
</body>
</html>