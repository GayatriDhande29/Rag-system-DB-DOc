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

use NeuronAI\Chat\Messages\AssistantMessage;
use NeuronAI\Chat\Messages\Message;
use NeuronAI\Providers\AIProviderInterface;
use NeuronAI\Providers\MessageMapperInterface;
use NeuronAI\Providers\ToolPayloadMapperInterface;
use NeuronAI\RAG\Document as RAGDocument;
use NeuronAI\RAG\Embeddings\EmbeddingsProviderInterface;
use NeuronAI\RAG\RAG;
use NeuronAI\RAG\VectorStore\FileVectorStore;
use NeuronAI\RAG\VectorStore\VectorStoreInterface;
use GuzzleHttp\Promise\Promise;
use GuzzleHttp\Promise\PromiseInterface;

// Custom Message Mapper for Gemini
class GeminiMessageMapper implements MessageMapperInterface
{
    public function map($message): array
    {
        return [
            'role' => $message->getRole(),
            'content' => $message->getContent()
        ];
    }
}

// Custom Tool Payload Mapper for Gemini
class GeminiToolPayloadMapper implements ToolPayloadMapperInterface
{
    public function map($tool): array
    {
        return [
            'name' => $tool->name,
            'parameters' => $tool->parameters
        ];
    }
}

// Custom Gemini Provider
class GeminiProvider implements AIProviderInterface
{
    private $apiKey;
    private $model;
    private $systemPrompt = '';
    private $tools = [];
    private $messageMapper;
    private $toolPayloadMapper;
    private $client;
    
    public function __construct(string $apiKey, string $model = 'gemini-pro')
    {
        $this->apiKey = $apiKey;
        $this->model = $model;
        $this->messageMapper = new GeminiMessageMapper();
        $this->toolPayloadMapper = new GeminiToolPayloadMapper();
        // Initialize a default client
        $this->client = new \GuzzleHttp\Client();
    }
    
    public function chat(array $messages): Message
    {
        // URL encode the API key to handle special characters
        $apiKey = urlencode($this->apiKey);
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent?key={$apiKey}";
        
        // Convert messages to Gemini format
        $contents = [];
        
        // Add system prompt first if it exists
        if (!empty($this->systemPrompt)) {
            $contents[] = [
                'role' => 'user',
                'parts' => [
                    ['text' => $this->systemPrompt]
                ]
            ];
            $contents[] = [
                'role' => 'model',
                'parts' => [
                    ['text' => 'I understand. I will follow these instructions.']
                ]
            ];
        }
        
        // Add the rest of the messages
        foreach ($messages as $message) {
            $role = $message->getRole() === 'user' ? 'user' : 'model';
            $contents[] = [
                'role' => $role,
                'parts' => [
                    ['text' => $message->getContent()]
                ]
            ];
        }
        
        $payload = [
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => 0.7,
                'topK' => 40,
                'topP' => 0.95,
                'maxOutputTokens' => 1024,
            ]
        ];
        
        $response = $this->makeRequest($url, $payload);
        
        // Extract the text from the response
        $text = '';
        if (isset($response['candidates'][0]['content']['parts'][0]['text'])) {
            $text = $response['candidates'][0]['content']['parts'][0]['text'];
        }
        
        // Return a proper Message object
        return new AssistantMessage($text);
    }
    
    public function systemPrompt(?string $prompt): AIProviderInterface
    {
        if ($prompt !== null) {
            $this->systemPrompt = $prompt;
        }
        return $this;
    }
    
    public function setTools(array $tools): AIProviderInterface
    {
        $this->tools = $tools;
        return $this;
    }
    
    public function messageMapper(): MessageMapperInterface
    {
        return $this->messageMapper;
    }
    
    public function toolPayloadMapper(): ToolPayloadMapperInterface
    {
        return $this->toolPayloadMapper;
    }
    
    public function setClient($client): AIProviderInterface
    {
        $this->client = $client;
        return $this;
    }
    
    public function chatAsync(array $messages): PromiseInterface
    {
        // Create a new promise
        $promise = new Promise(function () use (&$promise, $messages) {
            try {
                // Get the response synchronously
                $response = $this->chat($messages);
                // Resolve the promise with the response
                $promise->resolve($response);
            } catch (\Exception $e) {
                // Reject the promise if there's an error
                $promise->reject($e);
            }
        });
        
        return $promise;
    }
    
    public function structured(array $messages, string $class, array $response_schema): Message
    {
        // Add instructions for structured output to the system prompt
        $originalPrompt = $this->systemPrompt;
        $structuredPrompt = $originalPrompt . "\n\nPlease provide your response in a structured format that matches the following schema: " . json_encode($response_schema);
        $this->systemPrompt = $structuredPrompt;
        
        try {
            // Get the structured response
            $response = $this->chat($messages);
            return $response;
        } finally {
            // Restore the original system prompt
            $this->systemPrompt = $originalPrompt;
        }
    }
    
    public function stream(array|string $messages, callable $executeToolsCallback): \Generator
    {
        // For simplicity, we'll just return the result from the non-streaming version
        if (is_string($messages)) {
            $messages = [new \NeuronAI\Chat\Messages\UserMessage($messages)];
        }
        
        $response = $this->chat($messages);
        yield $response;
    }
    
    public function model(string $model): AIProviderInterface
    {
        $this->model = $model;
        return $this;
    }
    
    public function getModel(): string
    {
        return $this->model;
    }
    
    private function makeRequest(string $url, array $payload): array
    {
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
            throw new Exception("Gemini API error: HTTP {$httpCode} - Response: {$response} - Curl error: {$error}");
        }
        
        return json_decode($response, true);
    }
}

// Custom Gemini Embeddings Provider
class GeminiEmbeddingsProvider implements EmbeddingsProviderInterface
{
    private $apiKey;
    private $model;
    
    public function __construct(string $apiKey, string $model = 'models/embedding-001')
    {
        $this->apiKey = $apiKey;
        $this->model = $model;
    }
    
    public function embedDocuments(array $documents): array
    {
        $embeddings = [];
        foreach ($documents as $document) {
            $embeddedDoc = $this->embedDocument($document);
            $embeddings[] = $embeddedDoc->getEmbedding();
        }
        return $embeddings;
    }
    
    public function embedQuery(string $text): array
    {
        return $this->embedText($text);
    }
    
    public function embedDocument(RAGDocument $document): RAGDocument
    {
        // Get the embedding for the document content
        $embedding = $this->embedText($document->getContent());
        
        // Create a new document with the embedding
        $newDocument = new RAGDocument(
            $document->getContent(),
            $document->getMetadata(),
            $embedding
        );
        
        return $newDocument;
    }
    
    public function embedText(string $text): array
    {
        // Check if API key is available
        if (empty($this->apiKey)) {
            throw new Exception("Gemini API key is missing");
        }
        
        // Truncate text if it's too long (Gemini has limits)
        if (strlen($text) > 2000) {
            $text = substr($text, 0, 2000);
        }
        
        // URL encode the API key to handle special characters
        $apiKey = urlencode($this->apiKey);
        $url = "https://generativelanguage.googleapis.com/v1beta/{$this->model}:embedContent?key={$apiKey}";
        
        $payload = [
            'model' => $this->model,
            'content' => [
                'parts' => [
                    ['text' => $text]
                ]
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
            throw new Exception("Gemini Embedding API error: HTTP {$httpCode} - Response: {$response} - Curl error: {$error}");
        }
        
        $responseData = json_decode($response, true);
        
        // Check if the response has the expected structure
        if (!isset($responseData['embedding']) || !isset($responseData['embedding']['values'])) {
            throw new Exception("Invalid response structure from Gemini Embedding API: " . $response);
        }
        
        return $responseData['embedding']['values'] ?? [];
    }
}

class GeminiBot extends RAG
{
    protected function provider(): AIProviderInterface
    {
        return new GeminiProvider(
            apiKey: getenv('GEMINI_API_KEY'),
            model: 'gemini-pro',
        );
    }
    
    public function instructions(): string
    {
        return "You are an AI assistant specialized in Laravel. Use the provided documentation to answer questions accurately. If the information is not in the documentation, say so.";
    }
    
    protected function embeddings(): EmbeddingsProviderInterface
    {
        return new GeminiEmbeddingsProvider(
            apiKey: getenv('GEMINI_API_KEY'),
            model: 'models/embedding-001',
        );
    }
    
    protected function vectorStore(): VectorStoreInterface
    {
        return new FileVectorStore(
            directory: __DIR__ . '/..',
            name: "laravel-doc-gemini",
            ext: ".store",
            topK: 3
        );
    }
}
?>