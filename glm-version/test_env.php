<?php
// Test script to check environment variable loading

$envFile = __DIR__ . '/../.env';
echo "Looking for .env file at: " . $envFile . "<br>";

if (file_exists($envFile)) {
    echo ".env file exists.<br>";
    
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    echo "Found " . count($lines) . " lines in .env file.<br>";
    
    foreach ($lines as $line) {
        echo "Line: " . htmlspecialchars($line) . "<br>";
        
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $_ENV[$key] = $value;
            putenv("$key=$value");
            echo "Set environment variable: $key = " . htmlspecialchars($value) . "<br>";
        }
    }
    
    echo "<br>Environment variables after loading:<br>";
    echo "GLM_API_KEY from getenv(): " . (getenv('GLM_API_KEY') ? 'Found' : 'Not found') . "<br>";
    echo "GLM_API_KEY from \$_ENV: " . (isset($_ENV['GLM_API_KEY']) ? 'Found' : 'Not found') . "<br>";
    echo "GLM_API_KEY value: " . (getenv('GLM_API_KEY') ? substr(getenv('GLM_API_KEY'), 0, 10) . '...' : 'Not set') . "<br>";
} else {
    echo ".env file does not exist.<br>";
}
?>