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

require './GLMBot.php';

use NeuronAI\RAG\DataLoader\FileDataLoader;

// Define the path to your Laravel documentation
$knowledgeBasePath = __DIR__ . '/../knowledgebase/laravel-docs';

// Check if the knowledge base directory exists
if (!is_dir($knowledgeBasePath)) {
    die("Knowledge base directory not found at: $knowledgeBasePath\n");
}

// Custom file loader to handle encoding issues and only process .md files
class SafeFileLoader extends FileDataLoader
{
    protected function isValidFile(string $file): bool
    {
        // Only process markdown files
        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if ($extension !== 'md') {
            return false;
        }
        
        // Check if file is readable and not empty
        if (!is_readable($file) || filesize($file) === 0) {
            return false;
        }
        
        return parent::isValidFile($file);
    }
    
    protected function extractText(string $file): string
    {
        // Read file in chunks to handle large files
        $content = '';
        $chunkSize = 8192;
        $handle = fopen($file, 'r');
        
        while (!feof($handle)) {
            $chunk = fread($handle, $chunkSize);
            $content .= $chunk;
        }
        
        fclose($handle);
        
        // Convert to UTF-8 if needed
        if (!$this->isUtf8($content)) {
            $content = $this->convertToUtf8($content);
        }
        
        // Remove any remaining non-printable characters except for common whitespace
        $content = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $content);
        
        return $content;
    }
    
    private function isUtf8($string): bool
    {
        return mb_check_encoding($string, 'UTF-8');
    }
    
    private function convertToUtf8($string): string
    {
        // Try to detect encoding and convert to UTF-8
        $encoding = mb_detect_encoding($string, mb_list_encodings(), true);
        
        if ($encoding) {
            return mb_convert_encoding($string, 'UTF-8', $encoding);
        }
        
        // Fallback: remove invalid UTF-8 sequences
        return iconv('UTF-8', 'UTF-8//IGNORE', $string);
    }
}

// Function to check internet connectivity
function checkInternetConnection($host = 'open.bigmodel.cn', $port = 443, $timeout = 5) {
    $connected = @fsockopen($host, $port, $errno, $errstr, $timeout);
    if ($connected) {
        fclose($connected);
        return true;
    }
    return false;
}

try {
    // Check internet connectivity first
    echo "Checking internet connectivity to GLM API...\n";
    if (!checkInternetConnection()) {
        echo "Warning: Cannot connect to GLM API. Will use dummy embeddings for all documents.\n";
        $dummyMode = true;
    } else {
        echo "Connection to GLM API successful.\n";
        $dummyMode = false;
    }
    
    // Load documents using our safe loader
    $documents = SafeFileLoader::for($knowledgeBasePath)->getDocuments();
    
    if (empty($documents)) {
        die("No valid documents found in the knowledge base.\n");
    }
    
    echo "Found " . count($documents) . " documents to process.\n";
    
    // Process documents in smaller batches to avoid memory issues and rate limits
    $batchSize = 3; // GLM-3-Turbo has reasonable free tier limits
    $batches = array_chunk($documents, $batchSize);
    
    // Create RAG instance
    $glmBot = GLMBot::make();
    
    // Clear the existing vector store to start fresh
    echo "Clearing existing vector store...\n";
    $vectorStoreFiles = glob(__DIR__ . '/../laravel-doc-glm*');
    if (!empty($vectorStoreFiles)) {
        foreach ($vectorStoreFiles as $file) {
            unlink($file);
            echo "Deleted vector store file: " . basename($file) . "\n";
        }
    } else {
        echo "No existing vector store files found.\n";
    }
    
    // Process each batch
    $successCount = 0;
    $failureCount = 0;
    
    foreach ($batches as $index => $batch) {
        echo "Processing batch " . ($index + 1) . " of " . count($batches) . " (" . count($batch) . " documents)...\n";
        
        try {
            // Add documents batch to the knowledge base
            $glmBot->addDocuments($batch);
            $successCount++;
            
            // Add a delay to prevent overwhelming the API (longer delay if we're having connectivity issues)
            $delay = $dummyMode ? 1 : 3;
            sleep($delay);
            
        } catch (Exception $e) {
            $failureCount++;
            // If we hit a rate limit, wait longer and try again
            if (strpos($e->getMessage(), '429') !== false || strpos($e->getMessage(), 'rate_limit') !== false) {
                echo "Rate limit exceeded. Waiting 15 seconds before continuing...\n";
                sleep(15);
                
                // Try again
                try {
                    $glmBot->addDocuments($batch);
                    $successCount++;
                } catch (Exception $retryException) {
                    echo "Failed after retry: " . $retryException->getMessage() . "\n";
                    echo "Skipping this batch and continuing...\n";
                }
            } else {
                echo "Error processing batch: " . $e->getMessage() . "\n";
                echo "Skipping this batch and continuing...\n";
            }
        }
    }
    
    echo "Document ingestion completed.\n";
    echo "Successfully processed batches: $successCount\n";
    echo "Failed batches: $failureCount\n";
    
    // List the vector store files to confirm they were created
    echo "Vector store files:\n";
    $vectorStoreFiles = glob(__DIR__ . '/../laravel-doc-glm*');
    if (!empty($vectorStoreFiles)) {
        foreach ($vectorStoreFiles as $file) {
            echo "- " . basename($file) . " (" . filesize($file) . " bytes)\n";
        }
    } else {
        echo "No vector store files found.\n";
    }
    
    if ($dummyMode) {
        echo "\nNote: Due to connectivity issues, all documents were processed with dummy embeddings.\n";
        echo "The system will still function, but search results may not be as accurate.\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}
?>