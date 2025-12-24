<?php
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

class SimpleGeminiAssistant
{
    private $apiKey;
    private $docsPath;
    private $documents = [];
    
    public function __construct(string $apiKey, string $docsPath)
    {
        $this->apiKey = $apiKey;
        $this->docsPath = $docsPath;
        $this->loadDocuments();
    }
    
    private function loadDocuments()
    {
        // Only load important documentation files to stay within limits
        $importantFiles = [
            'documentation.md',
            'getting-started.md',
            'installation.md',
            'configuration.md',
            'routing.md',
            'middleware.md',
            'controllers.md',
            'requests.md',
            'responses.md',
            'views.md',
            'blade.md',
            'database.md',
            'eloquent.md',
            'migrations.md',
            'seeding.md',
            'artisan.md',
            'testing.md',
            'authentication.md',
            'authorization.md',
            'verification.md',
            'encryption.md',
            'hashing.md',
            'packages.md',
            'helpers.md'
        ];
        
        foreach ($importantFiles as $file) {
            $filePath = $this->docsPath . '/' . $file;
            if (file_exists($filePath)) {
                $content = file_get_contents($filePath);
                // Limit content size to avoid overly long prompts
                $this->documents[$file] = substr($content, 0, 5000);
            }
        }
        
        echo "Loaded " . count($this->documents) . " documents.\n";
    }
    
    public function askQuestion(string $question): string
    {
        // Find the most relevant document based on simple keyword matching
        $relevantDoc = $this->findMostRelevantDocument($question);
        
        if (!$relevantDoc) {
            return "I couldn't find relevant documentation for your question.";
        }
        
        // Create a prompt with the relevant document content
        $prompt = "You are a Laravel expert. Based on the following documentation, answer the user's question accurately and concisely.\n\n";
        $prompt .= "Documentation from " . $relevantDoc['filename'] . ":\n";
        $prompt .= $relevantDoc['content'] . "\n\n";
        $prompt .= "Question: " . $question . "\n\n";
        $prompt .= "Answer:";
        
        // Call the Gemini API
        $response = $this->callGeminiAPI($prompt);
        
        // Add a note about the source document
        $response .= "\n\n<em>Source: " . htmlspecialchars($relevantDoc['filename']) . "</em>";
        
        return $response;
    }
    
    private function findMostRelevantDocument(string $question): ?array
    {
        $questionLower = strtolower($question);
        $bestScore = 0;
        $bestDoc = null;
        
        // Keywords for different Laravel topics
        $topicKeywords = [
            'routing' => ['route', 'routing', 'url', 'path', 'controller'],
            'database' => ['database', 'db', 'sql', 'query', 'migration', 'schema'],
            'eloquent' => ['eloquent', 'model', 'orm', 'relationship'],
            'authentication' => ['auth', 'authentication', 'login', 'user', 'password'],
            'blade' => ['blade', 'template', 'view', 'directive'],
            'controller' => ['controller', 'request', 'response'],
            'middleware' => ['middleware', 'filter', 'pipe'],
            'validation' => ['validation', 'validate', 'rule'],
            'testing' => ['test', 'testing', 'assert'],
            'artisan' => ['artisan', 'command', 'cli'],
            'configuration' => ['config', 'env', 'setting'],
            'installation' => ['install', 'setup', 'requirement'],
        ];
        
        // First, try to match topics
        foreach ($topicKeywords as $topic => $keywords) {
            foreach ($keywords as $keyword) {
                if (strpos($questionLower, $keyword) !== false) {
                    // Look for a document that matches this topic
                    foreach ($this->documents as $filename => $content) {
                        if (strpos($filename, $topic) !== false || strpos(strtolower($content), $keyword) !== false) {
                            return [
                                'filename' => $filename,
                                'content' => $content
                            ];
                        }
                    }
                }
            }
        }
        
        // If no topic match, use simple keyword matching
        foreach ($this->documents as $filename => $content) {
            $score = 0;
            $contentLower = strtolower($content);
            
            $keywords = explode(' ', $questionLower);
            foreach ($keywords as $keyword) {
                if (strlen($keyword) > 3) { // Only consider keywords longer than 3 characters
                    $score += substr_count($contentLower, $keyword);
                }
            }
            
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestDoc = [
                    'filename' => $filename,
                    'content' => $content
                ];
            }
        }
        
        return $bestDoc;
    }
    
    private function callGeminiAPI(string $prompt): string
    {
        $apiKey = urlencode($this->apiKey);
        
        // Try different API endpoints and models
        $configs = [
            // Try v1 API first
            [
                'url' => "https://generativelanguage.googleapis.com/v1/models/gemini-pro:generateContent?key={$apiKey}",
                'name' => 'v1 gemini-pro'
            ],
            // Try v1beta with different model formats
            [
                'url' => "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.0-pro:generateContent?key={$apiKey}",
                'name' => 'v1beta gemini-1.0-pro'
            ],
            [
                'url' => "https://generativelanguage.googleapis.com/v1beta/models/gemini-pro-latest:generateContent?key={$apiKey}",
                'name' => 'v1beta gemini-pro-latest'
            ],
            // Try the older format
            [
                'url' => "https://generativelanguage.googleapis.com/v1beta/gemini-pro:generateContent?key={$apiKey}",
                'name' => 'v1beta gemini-pro (no models/)'
            ]
        ];
        
        $lastError = null;
        
        foreach ($configs as $config) {
            try {
                $url = $config['url'];
                
                $payload = [
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [
                                ['text' => $prompt]
                            ]
                        ]
                    ],
                    'generationConfig' => [
                        'temperature' => 0.2,
                        'topK' => 40,
                        'topP' => 0.95,
                        'maxOutputTokens' => 1024,
                    ]
                ];
                
                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Content-Type: application/json'
                ]);
                
                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $error = curl_error($ch);
                curl_close($ch);
                
                if ($httpCode !== 200) {
                    throw new Exception("Gemini API error with {$config['name']}: HTTP {$httpCode} - Response: {$response} - Curl error: {$error}");
                }
                
                $responseData = json_decode($response, true);
                
                if (isset($responseData['candidates'][0]['content']['parts'][0]['text'])) {
                    return $responseData['candidates'][0]['content']['parts'][0]['text'];
                }
                
                // If we got a response but no text, try the next config
                $lastError = "No text in response from {$config['name']}";
                continue;
                
            } catch (Exception $e) {
                // Save the error and try the next config
                $lastError = $e->getMessage();
                continue;
            }
        }
        
        // If we've tried all configs and none worked, throw the last error
        throw new Exception("Failed to get a response from any Gemini API configuration. Last error: {$lastError}");
    }
}
?>