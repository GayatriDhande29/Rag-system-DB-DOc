<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
// Check if vendor/autoload.php exists
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
} else {
    die("Please run 'composer install' in the project root.");
}

// Import required classes
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Smalot\PdfParser\Parser as PdfParser;
use PhpOffice\PhpWord\IOFactory as PhpWordIOFactory;
use Symfony\Component\DomCrawler\Crawler;
use League\CommonMark\CommonMarkConverter;

class GLMRAGSystem {
    private $apiKey;
    private $httpClient;
    private $vectorStore = [];
    private $embeddingCache = [];
    private $db;
    private $documentManager;
    private $conversationManager;
    private $dbIngestor;
    private $conversationHistory = [];
    
    public function __construct($apiKey) {
        $this->apiKey = $apiKey;
        $this->httpClient = new Client([
            'base_uri' => 'https://open.bigmodel.cn/api/paas/v4/',
            'headers' => [
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json'
            ]
        ]);
        
        // Initialize database
        require_once 'Database.php';
        $this->db = new Database();
        $conn = $this->db->getConnection();
        
        // Initialize managers
        require_once 'DocumentManager.php';
        $this->documentManager = new DocumentManager($conn);
        
        require_once 'ConversationManager.php';
        $this->conversationManager = new ConversationManager($conn);
        
        // Initialize database ingestor
        require_once 'DatabaseIngestor.php';
        $this->dbIngestor = new DatabaseIngestor(
            $this->db->getHost(),
            $this->db->getDbName(),
            $this->db->getUsername(),
            $this->db->getPassword()
        );
        
        // Load vector store from database
        $this->loadVectorStore();
    }

    // Document Ingestion
    public function ingestDocument($filePath, $filename) {
        try {
            // Check if file exists
            if (!file_exists($filePath)) {
                throw new Exception("File not found: " . $filePath);
            }
            
            // Extract text
            $text = $this->extractText($filePath);
            
            if (empty($text)) {
                throw new Exception("No text could be extracted from the file");
            }
            
            // Get file extension
            $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            
            // Add document to database
            $document_id = $this->documentManager->addDocument(
                $filename, 
                $extension, 
                $filePath
            );
            
            if(!$document_id) {
                throw new Exception("Failed to add document to database");
            }
            
            // Split into chunks
            $chunks = $this->splitIntoChunks($text, 500);
            
            if (empty($chunks)) {
                throw new Exception("No chunks were created from the text");
            }
            
            // Process chunks and save to database
            $processed_chunks = 0;
            foreach ($chunks as $chunk) {
                $embedding = $this->getEmbedding($chunk);
                if ($embedding) {
                    $this->documentManager->addDocumentChunk($document_id, $chunk, $embedding);
                    $processed_chunks++;
                }
            }
            
            // Reload vector store
            $this->loadVectorStore();
            
            return $processed_chunks . " chunks processed";
        } catch (Exception $e) {
            $this->logError("Document ingestion error: " . $e->getMessage());
            throw $e;
        }
    }

    // Database Ingestion Method
   public function ingestDatabase($host, $dbname, $username, $password, $query, $documentName = "Database Data") {
    try {
        // Create database ingestor
        $dbIngestor = new DatabaseIngestor($host, $dbname, $username, $password);
        
        // Execute the query to get all rows
        $rows = $dbIngestor->executeQuery($query);
        
        if (empty($rows)) {
            throw new Exception("No data returned from the query");
        }
        
        // Create a document record in the documents table
        $document_id = $this->documentManager->addDocument(
            $documentName,
            'database',
            '' // No file path for database
        );
        
        if (!$document_id) {
            throw new Exception("Failed to create document record");
        }
        
        // Get the table name from the query for better context
        preg_match("/FROM\s+`?(\w+)`?/i", $query, $matches);
        $tableName = $matches[1] ?? 'unknown_table';
        
        // Create a summary chunk with key statistics
        $summary = "Table: $tableName\n";
        $summary .= "Total records: " . count($rows) . "\n";
        
        // Get table schema
        $schema = $dbIngestor->getTableSchema($tableName);
        $summary .= "Columns: " . implode(", ", array_column($schema, 'Field')) . "\n";
        
        // Add this summary as a high-priority chunk
        $summaryEmbedding = $this->getEmbedding($summary);
        if ($summaryEmbedding) {
            $this->documentManager->addDocumentChunk($document_id, $summary, $summaryEmbedding);
        }
        
        $processed_chunks = 1; // Count the summary chunk
        
        // Process each row as a separate chunk with context
        foreach ($rows as $row) {
            // Convert the row to a text string with context
            $text = $dbIngestor->convertRowToText($row);
            
            // Add context about which table this data comes from
            $contextualText = "Table: $tableName, Record: " . $text;
            
            // Split into chunks if necessary
            $chunks = $this->splitIntoChunks($contextualText, 500);
            
            foreach ($chunks as $chunk) {
                $embedding = $this->getEmbedding($chunk);
                if ($embedding) {
                    $this->documentManager->addDocumentChunk($document_id, $chunk, $embedding);
                    $processed_chunks++;
                }
            }
        }
        
        // Reload vector store
        $this->loadVectorStore();
        
        return $processed_chunks . " chunks processed from database";
    } catch (Exception $e) {
        $this->logError("Database ingestion error: " . $e->getMessage());
        throw $e;
    }
}

    // Main Query Method
    public function query($question) {
        // Get embedding for the question
        $questionEmbedding = $this->getEmbedding($question);
        if (!$questionEmbedding) { 
            return "Error processing question";
        }
        
        // Retrieve context from vector store (includes both documents and database)
        $context = $this->retrieveContext($questionEmbedding);
        
        // Check if we have relevant context
        $hasRelevantContext = !empty($context) && $context[0]['similarity'] >= 0.3;
        
        if ($hasRelevantContext) {
            // Generate answer using the context
            return $this->generateAnswer($question, $context);
        } else {
            // Fall back to general knowledge
            $generalAnswer = $this->generalQuery($question);
            return "I couldn't find specific information in the knowledge base to answer your question. However, based on my general knowledge: " . $generalAnswer;
        }
    }

    // General Knowledge Query
    public function generalQuery($question) {
        try {
            $response = $this->httpClient->post('chat/completions', [
                'json' => [
                    'model' => 'glm-4-air',
                    'messages' => [
                        ['role' => 'user', 'content' => $question]
                    ]
                ]
            ]);
            
            $data = json_decode($response->getBody(), true);
            return $data['choices'][0]['message']['content'] ?? "No answer generated";
        } catch (RequestException $e) {
            $this->logError("General query error: " . $e->getMessage());
            return "Error generating answer";
        }
    }

    // Hybrid Query (same as main query now)
    public function hybridQuery($question) {
        return $this->query($question);
    }

    // Query with conversation history
    public function queryWithHistory($question, $conversation_id = null) {
        // Create new conversation if not provided
        if(!$conversation_id) {
            $conversation_id = $this->conversationManager->createConversation();
        }
        
        // Add user question to database
        $this->conversationManager->addMessage($conversation_id, 'user', $question);
        
        // Process the question
        $answer = $this->query($question);
        
        // Add assistant answer to database
        $this->conversationManager->addMessage($conversation_id, 'assistant', $answer);
        
        return $answer;
    }

    // Get all database tables
    public function getDatabaseTables() {
        try {
            return $this->dbIngestor->getAllTableNames();
        } catch (Exception $e) {
            $this->logError("Error getting database tables: " . $e->getMessage());
            return [];
        }
    }
    
    // Get table schema
    public function getTableSchema($tableName) {
        try {
            return $this->dbIngestor->getTableSchema($tableName);
        } catch (Exception $e) {
            $this->logError("Error getting table schema: " . $e->getMessage());
            return [];
        }
    }
    
    // Retrieve context from vector store
  private function retrieveContext($questionEmbedding, $topK = 3) {
    $similarities = [];
    
    // First, check if the question is asking for counts or statistics
    $countKeywords = ['how many', 'count', 'number of', 'total'];
    $isCountQuestion = false;
    foreach ($countKeywords as $keyword) {
        if (stripos($questionEmbedding, $keyword) !== false) {
            $isCountQuestion = true;
            break;
        }
    }
    
    foreach ($this->vectorStore as $item) {
        $similarity = $this->cosineSimilarity($questionEmbedding, $item['embedding']);
        
        // Boost similarity for summary chunks if it's a count question
        if ($isCountQuestion && stripos($item['content'], 'Total records:') !== false) {
            $similarity *= 1.5; // Boost by 50%
        }
        
        $similarities[] = [
            'text' => $item['content'],
            'similarity' => $similarity,
            'source_type' => $item['source_type'] ?? 'unknown'
        ];
    }
    
    usort($similarities, function($a, $b) {
        return $b['similarity'] <=> $a['similarity'];
    });
    
    return array_slice($similarities, 0, $topK);
}

    // Get conversation history from database
    public function getConversationHistory($conversation_id) {
        return $this->conversationManager->getConversationMessages($conversation_id);
    }

    // Get all documents
    public function getAllDocuments() {
        return $this->documentManager->getAllDocuments();
    }

    // Delete document from database
    public function deleteDocument($document_id) {
        $result = $this->documentManager->deleteDocument($document_id);
        $this->loadVectorStore(); // Reload vector store after deletion
        return $result;
    }

    // Load vector store from database
    private function loadVectorStore() {
        $this->vectorStore = $this->documentManager->getAllDocumentChunks();
    }

    // Enhanced Text Extraction Method
    private function extractText($filePath) {
        // Check if file exists
        if (!file_exists($filePath)) {
            throw new Exception("File not found: " . $filePath);
        }
        
        // Get file extension and convert to lowercase
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        
        // Log the file extension for debugging
        $this->logError("Processing file with extension: " . $extension);
        
        switch($extension) {
            case 'txt':
                return file_get_contents($filePath);
            case 'pdf':
                return $this->extractPdfText($filePath);
            case 'docx':
                return $this->extractDocxText($filePath);
            case 'html':
            case 'htm':
                return $this->extractHtmlText($filePath);
            case 'md':
            case 'markdown':
                return $this->extractMarkdownText($filePath);
            default:
                // Log the unsupported file type
                $this->logError("Unsupported file type: " . $extension . " for file: " . $filePath);
                throw new Exception("Unsupported file type: " . $extension . ". Supported formats are: TXT, PDF, DOCX, HTML, Markdown");
        }
    }

    // PDF Text Extraction
    private function extractPdfText($filePath) {
        try {
            $parser = new PdfParser();
            $pdf = $parser->parseFile($filePath);
            return $pdf->getText();
        } catch (Exception $e) {
            $this->logError("PDF extraction error: " . $e->getMessage());
            return "Error extracting PDF text: " . $e->getMessage();
        }
    }

    // DOCX Text Extraction
    private function extractDocxText($filePath) {
        try {
            $phpWord = PhpWordIOFactory::load($filePath);
            $text = '';
            
            foreach ($phpWord->getSections() as $section) {
                foreach ($section->getElements() as $element) {
                    if (method_exists($element, 'getText')) {
                        $text .= $element->getText() . "\n";
                    }
                }
            }
            
            return $text;
        } catch (Exception $e) {
            $this->logError("DOCX extraction error: " . $e->getMessage());
            return "Error extracting DOCX text: " . $e->getMessage();
        }
    }

    // HTML Text Extraction
    private function extractHtmlText($filePath) {
        try {
            $html = file_get_contents($filePath);
            
            // Use Symfony DomCrawler
            $crawler = new Crawler($html);
            
            // Remove script and style elements
            $crawler->filter('script, style')->each(function (Crawler $node) {
                foreach ($node as $n) {
                    $n->parentNode->removeChild($n);
                }
            });
            
            return $crawler->text();
        } catch (Exception $e) {
            $this->logError("HTML extraction error: " . $e->getMessage());
            return "Error extracting HTML text: " . $e->getMessage();
        }
    }

    // Markdown Text Extraction
    private function extractMarkdownText($filePath) {
        try {
            $markdown = file_get_contents($filePath);
            $converter = new CommonMarkConverter([
                'html_input' => 'strip',
                'allow_unsafe_links' => false,
            ]);
            
            $html = $converter->convertToHtml($markdown);
            
            // Now extract text from HTML
            $crawler = new Crawler($html);
            return $crawler->text();
        } catch (Exception $e) {
            $this->logError("Markdown extraction error: " . $e->getMessage());
            return "Error extracting Markdown text: " . $e->getMessage();
        }
    }

    // Helper methods
    private function splitIntoChunks($text, $chunkSize) {
        $chunks = [];
        $words = explode(' ', $text);
        $currentChunk = '';
        
        foreach ($words as $word) {
            if (strlen($currentChunk . ' ' . $word) <= $chunkSize) {
                $currentChunk .= ' ' . $word;
            } else {
                $chunks[] = trim($currentChunk);
                $currentChunk = $word;
            }
        }
        
        if (!empty($currentChunk)) {
            $chunks[] = trim($currentChunk);
        }
        
        return $chunks;
    }

    private function getEmbedding($text) {
        $cacheKey = md5($text);
        if (isset($this->embeddingCache[$cacheKey])) {
            return $this->embeddingCache[$cacheKey];
        }
        
        try {
            $response = $this->httpClient->post('embeddings', [
                'json' => [
                    'model' => 'embedding-2',
                    'input' => $text
                ]
            ]);
            
            $data = json_decode($response->getBody(), true);
            $embedding = $data['data'][0]['embedding'] ?? null;
            
            if ($embedding) {
                $this->embeddingCache[$cacheKey] = $embedding;
            }
            
            return $embedding;
        } catch (RequestException $e) {
            $this->logError("Embedding error: " . $e->getMessage());
            if ($e->hasResponse()) {
                $responseBody = $e->getResponse()->getBody()->getContents();
                $this->logError("Embedding error response: " . $responseBody);
            }
            return null;
        }
    }

 private function generateAnswer($question, $context) {
    $contextText = '';
    foreach ($context as $item) {
        $contextText .= $item['text'] . "\n\n";
    }
    
    // Check if the question is asking for a count
    $countKeywords = ['how many', 'count', 'number of', 'total'];
    $isCountQuestion = false;
    foreach ($countKeywords as $keyword) {
        if (stripos($question, $keyword) !== false) {
            $isCountQuestion = true;
            break;
        }
    }
    
    if ($isCountQuestion) {
        // Look for count information in the context
        preg_match('/Total records:\s*(\d+)/', $contextText, $matches);
        if (isset($matches[1])) {
            return "There are {$matches[1]} records in the table.";
        }
    }
    
    $prompt = "You are a helpful assistant with access to a knowledge base that includes documents and database information. " .
              "Use the following context to answer the question if it's relevant. " .
              "If the context doesn't contain the answer, use your general knowledge to provide a complete response.\n\n" .
              "Context:\n" . $contextText . "\n\n" .
              "Question: " . $question . "\n\n" .
              "Answer:";
    
    try {
        $response = $this->httpClient->post('chat/completions', [
            'json' => [
                'model' => 'glm-4-air',
                'messages' => [
                    ['role' => 'user', 'content' => $prompt]
                ]
            ]
        ]);
        
        $data = json_decode($response->getBody(), true);
        return $data['choices'][0]['message']['content'] ?? "No answer generated";
    } catch (RequestException $e) {
        $this->logError("Generation error: " . $e->getMessage());
        return "Error generating answer";
    }
}



    private function cosineSimilarity($vecA, $vecB) {
        $dotProduct = 0;
        $normA = 0;
        $normB = 0;
        
        for ($i = 0; $i < count($vecA); $i++) {
            $dotProduct += $vecA[$i] * $vecB[$i];
            $normA += $vecA[$i] * $vecA[$i];
            $normB += $vecB[$i] * $vecB[$i];
        }
        
        return ($normA == 0 || $normB == 0) ? 0 : $dotProduct / (sqrt($normA) * sqrt($normB));
    }

    private function logError($message) {
        file_put_contents(__DIR__ . '/error.log', date('Y-m-d H:i:s') . " - " . $message . "\n", FILE_APPEND);
    }
    
    public function getVectorStoreSize() {
        return count($this->vectorStore);
    }
    
    public function debugVectorStore() {
        $debug = [
            'total_chunks' => $this->getVectorStoreSize(),
            'sample_chunks' => []
        ];
        
        // Get first 3 chunks for preview
        for ($i = 0; $i < min(3, count($this->vectorStore)); $i++) {
            $debug['sample_chunks'][] = [
                'text_preview' => substr($this->vectorStore[$i]['content'], 0, 100) . '...', // Use 'content' instead of 'text'
                'embedding_length' => count($this->vectorStore[$i]['embedding'])
            ];
        }
        
        return $debug;
    }

    // Add this method to make conversationManager accessible
    public function getConversationManager() {
        return $this->conversationManager;
    }
    
    // Debug method to get file information
    public function getFileInfo($filePath) {
        if (!file_exists($filePath)) {
            return "File not found: " . $filePath;
        }
        
        $info = [
            'path' => $filePath,
            'exists' => file_exists($filePath),
            'readable' => is_readable($filePath),
            'size' => filesize($filePath),
            'extension' => pathinfo($filePath, PATHINFO_EXTENSION),
            'mime' => mime_content_type($filePath),
            'basename' => basename($filePath)
        ];
        
        return $info;
    }
}
?>