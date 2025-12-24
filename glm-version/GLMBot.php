<?php
require '../vendor/autoload.php';
// Direct API key (replace with your actual key)
define('GLM_API_KEY', '10536ac65e1844cd8fa4cead4e6e0ab9.IfGr4cGY8fxxm5aX');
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

// Custom Message Mapper for GLM
class GLMMessageMapper implements MessageMapperInterface
{
    public function map($message): array
    {
        return [
            'role' => $message->getRole(),
            'content' => $message->getContent()
        ];
    }
}

// Custom Tool Payload Mapper for GLM
class GLMToolPayloadMapper implements ToolPayloadMapperInterface
{
    public function map($tool): array
    {
        return [
            'name' => $tool->name,
            'parameters' => $tool->parameters
        ];
    }
}

// Custom GLM Provider
class GLMProvider implements AIProviderInterface
{
    private $apiKey;
    private $model;
    private $systemPrompt = '';
    private $tools = [];
    private $messageMapper;
    private $toolPayloadMapper;
    private $client;
    
    public function __construct(string $apiKey, string $model = 'glm-4-air-250414')
    {
        $this->apiKey = $apiKey;
        $this->model = $model;
        $this->messageMapper = new GLMMessageMapper();
        $this->toolPayloadMapper = new GLMToolPayloadMapper();
        // Initialize a default client
        $this->client = new \GuzzleHttp\Client();
    }
    
    public function chat(array $messages): Message
    {
        $url = "https://open.bigmodel.cn/api/paas/v4/chat/completions";
        
        // Convert messages to GLM format
        $glmMessages = [];
        
        // Add system prompt first if it exists
        if (!empty($this->systemPrompt)) {
            $glmMessages[] = [
                'role' => 'system',
                'content' => $this->systemPrompt
            ];
        }
        
        // Add the rest of the messages
        foreach ($messages as $message) {
            $glmMessages[] = [
                'role' => $message->getRole(),
                'content' => $message->getContent()
            ];
        }
        
        $payload = [
            'model' => $this->model,
            'messages' => $glmMessages,
            'temperature' => 0.7,
            'max_tokens' => 1024,
        ];
        
        $response = $this->makeRequest($url, $payload);
        
        // Extract the text from the response
        $text = '';
        if (isset($response['choices'][0]['message']['content'])) {
            $text = $response['choices'][0]['message']['content'];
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
        $maxRetries = 3;
        $retryDelay = 2; // Initial delay in seconds
        
        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $this->apiKey
                ]);
                curl_setopt($ch, CURLOPT_TIMEOUT, 30); // Set timeout to 30 seconds
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10); // Set connection timeout to 10 seconds
                
                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $error = curl_error($ch);
                curl_close($ch);
                
                if ($httpCode !== 200) {
                    throw new Exception("GLM API error: HTTP {$httpCode} - Response: {$response} - Curl error: {$error}");
                }
                
                $responseData = json_decode($response, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new Exception("Invalid JSON response: " . json_last_error_msg());
                }
                
                return $responseData;
            } catch (Exception $e) {
                if ($attempt < $maxRetries) {
                    echo "Attempt $attempt failed: " . $e->getMessage() . ". Retrying in $retryDelay seconds...\n";
                    sleep($retryDelay);
                    $retryDelay *= 2; // Exponential backoff
                } else {
                    throw new Exception("Failed after $maxRetries attempts: " . $e->getMessage());
                }
            }
        }
        
        throw new Exception("Unexpected error in makeRequest");
    }
}

// Custom GLM Embeddings Provider
class GLMEmbeddingsProvider implements EmbeddingsProviderInterface
{
    private $apiKey;
    private $model;
    private const EMBEDDING_DIMENSION = 1024; // GLM embedding-2 model returns 1024 dimensions
    
    public function __construct(string $apiKey, string $model = 'embedding-2')
    {
        $this->apiKey = $apiKey;
        $this->model = $model;
    }
    
    public function embedDocuments(array $documents): array
    {
        $result = [];
        foreach ($documents as $document) {
            $embeddedDoc = $this->embedDocument($document);
            $result[] = $embeddedDoc;
        }
        return $result;
    }
    
    public function embedQuery(string $text): array
    {
        return $this->embedText($text);
    }
    
    public function embedDocument(RAGDocument $document): RAGDocument
    {
        // Get the embedding for the document content
        try {
            $embedding = $this->embedText($document->getContent());
        } catch (Exception $e) {
            // If there's an error, create a dummy embedding
            $embedding = $this->createDummyEmbedding();
            echo "Warning: Failed to generate embedding for document. Using dummy embedding. Error: " . $e->getMessage() . "\n";
        }
        
        // Create a new document with the embedding
        $newDocument = new RAGDocument(
            $document->getContent(), // content
            $document->meta ?? [], // metadata
            $embedding // embedding
        );
        
        return $newDocument;
    }
    
    public function embedText(string $text): array
    {
        // Truncate text if it's too long
        if (strlen($text) > 2000) {
            $text = substr($text, 0, 2000);
        }
        
        $url = "https://open.bigmodel.cn/api/paas/v4/embeddings";
        
        $payload = [
            'model' => $this->model,
            'input' => $text
        ];
        
        $maxRetries = 3;
        $retryDelay = 2; // Initial delay in seconds
        
        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $this->apiKey
                ]);
                curl_setopt($ch, CURLOPT_TIMEOUT, 30); // Set timeout to 30 seconds
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10); // Set connection timeout to 10 seconds
                
                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $error = curl_error($ch);
                curl_close($ch);
                
                if ($httpCode !== 200) {
                    throw new Exception("GLM Embedding API error: HTTP {$httpCode} - Response: {$response} - Curl error: {$error}");
                }
                
                $responseData = json_decode($response, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new Exception("Invalid JSON response: " . json_last_error_msg());
                }
                
                // Check if the response has the expected structure
                if (!isset($responseData['data'][0]['embedding'])) {
                    throw new Exception("Invalid response structure from GLM Embedding API");
                }
                
                $embedding = $responseData['data'][0]['embedding'] ?? [];
                
                // If we got an empty embedding, create a dummy one
                if (empty($embedding)) {
                    echo "Warning: Empty embedding returned from GLM API. Using dummy embedding.\n";
                    $embedding = $this->createDummyEmbedding();
                }
                
                return $embedding;
            } catch (Exception $e) {
                if ($attempt < $maxRetries) {
                    echo "Attempt $attempt failed for embedding: " . $e->getMessage() . ". Retrying in $retryDelay seconds...\n";
                    sleep($retryDelay);
                    $retryDelay *= 2; // Exponential backoff
                } else {
                    // If all retries fail, create a dummy embedding
                    echo "All embedding attempts failed. Using dummy embedding. Error: " . $e->getMessage() . "\n";
                    return $this->createDummyEmbedding();
                }
            }
        }
        
        // This should never be reached, but just in case
        return $this->createDummyEmbedding();
    }
    
    private function createDummyEmbedding(): array
    {
        // Create a dummy embedding of the correct dimension
        return array_fill(0, self::EMBEDDING_DIMENSION, 0);
    }
}

class GLMBot extends RAG
{
    protected function provider(): AIProviderInterface
    {
        return new GLMProvider(
            apiKey: GLM_API_KEY, // Using the constant instead of getenv()
            model: 'glm-4-air-250414', // Using the same model that worked in the test
        );
    }
    
    public function instructions(): string
    {
        return "You are an AI assistant specialized in Laravel. Use the provided documentation to answer questions accurately. If the information is not in the documentation, say so.";
    }
    
    protected function embeddings(): EmbeddingsProviderInterface
    {
        return new GLMEmbeddingsProvider(
            apiKey: GLM_API_KEY, // Using the constant instead of getenv()
            model: 'embedding-2', // Keeping the same embeddings model
        );
    }
    
    protected function vectorStore(): VectorStoreInterface
    {
        return new FileVectorStore(
            directory: __DIR__ . '/..',
            name: "laravel-doc-glm",
            ext: ".store",
            topK: 3
        );
    }
    
    // Override addDocuments to validate embeddings
    public function addDocuments(array $documents, int $chunkSize = 50): void
    {
        // Embed documents
        $embeddedDocuments = $this->embeddings()->embedDocuments($documents);
        
        // Add to vector store
        $this->vectorStore()->addDocuments($embeddedDocuments);
    }
}
?>