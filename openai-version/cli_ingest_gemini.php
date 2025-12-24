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

require './GeminiBot.php';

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

try {
    // Load documents using our safe loader
    $documents = SafeFileLoader::for($knowledgeBasePath)->getDocuments();
    
    if (empty($documents)) {
        die("No valid documents found in the knowledge base.\n");
    }
    
    echo "Found " . count($documents) . " documents to process.\n";
    
    // Process documents in smaller batches to avoid memory issues and rate limits
    $batchSize = 1; // Process one document at a time for free tier
    $batches = array_chunk($documents, $batchSize);
    
    // Create RAG instance
    $geminiBot = GeminiBot::make();
    
    // Process each batch with longer delays
    foreach ($batches as $index => $batch) {
        echo "Processing document " . ($index + 1) . " of " . count($batches) . "...\n";
        
        try {
            // Add documents batch to the knowledge base
            $geminiBot->addDocuments($batch);
            
            // Add a longer delay to prevent hitting rate limits
            sleep(10); // Wait 10 seconds between requests
            
            // Every 60 requests, wait even longer (reset minute quota)
            if (($index + 1) % 6 === 0) {
                echo "Reached 6 requests, waiting 60 seconds to reset minute quota...\n";
                sleep(60);
            }
            
        } catch (Exception $e) {
            // If we hit a rate limit, wait longer and try again
            if (strpos($e->getMessage(), '429') !== false || strpos($e->getMessage(), 'RESOURCE_EXHAUSTED') !== false) {
                echo "Rate limit exceeded. Waiting 60 seconds before continuing...\n";
                sleep(60);
                
                // Try again
                try {
                    $geminiBot->addDocuments($batch);
                } catch (Exception $retryException) {
                    echo "Failed after retry: " . $retryException->getMessage() . "\n";
                    echo "Skipping this document and continuing...\n";
                }
            } else {
                echo "Error processing document: " . $e->getMessage() . "\n";
                echo "Skipping this document and continuing...\n";
            }
        }
    }
    
    echo "Documents ingested successfully! Vector store created.\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}
?>