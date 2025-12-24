<!DOCTYPE html>
<html>
<head>
    <title>cURL Test</title>
</head>
<body>
    <h1>cURL Test</h1>
    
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
    
    echo "<h2>API Key</h2>";
    if ($apiKey) {
        echo "<p>API key: " . substr($apiKey, 0, 20) . "...</p>";
    } else {
        echo "<p>No API key found</p>";
    }
    
    if ($apiKey) {
        echo "<h2>Testing with cURL</h2>";
        
        // Initialize cURL session
        $ch = curl_init();
        
        // Set cURL options
        curl_setopt($ch, CURLOPT_URL, 'https://api.openai.com/v1/models');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
        ]);
        
        // Execute cURL request
        $response = curl_exec($ch);
        
        // Check for errors
        if (curl_errno($ch)) {
            echo "<p>cURL Error: " . curl_error($ch) . "</p>";
        } else {
            echo "<p>cURL Response:</p>";
            echo "<pre>" . htmlspecialchars($response) . "</pre>";
            
            // Decode JSON
            $data = json_decode($response, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                echo "<p>✓ Valid JSON response</p>";
                echo "<p>Models available: " . count($data['data']) . "</p>";
            } else {
                echo "<p>✗ Invalid JSON response</p>";
            }
        }
        
        // Close cURL session
        curl_close($ch);
        
        // Test embeddings with cURL
        echo "<h2>Testing Embeddings with cURL</h2>";
        
        $ch2 = curl_init();
        curl_setopt($ch2, CURLOPT_URL, 'https://api.openai.com/v1/embeddings');
        curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch2, CURLOPT_POST, true);
        curl_setopt($ch2, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
        ]);
        curl_setopt($ch2, CURLOPT_POSTFIELDS, json_encode([
            'model' => 'text-embedding-ada-002',
            'input' => 'test',
        ]));
        
        $embedResponse = curl_exec($ch2);
        
        if (curl_errno($ch2)) {
            echo "<p>cURL Error: " . curl_error($ch2) . "</p>";
        } else {
            echo "<p>Embeddings Response:</p>";
            echo "<pre>" . htmlspecialchars($embedResponse) . "</pre>";
            
            $embedData = json_decode($embedResponse, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                echo "<p>✓ Valid JSON response</p>";
                echo "<p>Embedding dimensions: " . count($embedData['data'][0]['embedding']) . "</p>";
            } else {
                echo "<p>✗ Invalid JSON response</p>";
            }
        }
        
        curl_close($ch2);
    }
    ?>
    
    <p><a href="index.php">Back to OpenAI Interface</a></p>
</body>
</html>