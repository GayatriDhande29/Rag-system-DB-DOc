<?php
// Test script to verify GLM embeddings API
define('GLM_API_KEY', '10536ac65e1844cd8fa4cead4e6e0ab9.IfGr4cGY8fxxm5aX');

function testGLMEmbeddings() {
    $url = "https://open.bigmodel.cn/api/paas/v4/embeddings";
    
    $payload = [
        'model' => 'embedding-2',
        'input' => 'This is a test sentence for embedding generation.'
    ];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . GLM_API_KEY
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    echo "HTTP Code: " . $httpCode . "<br>";
    echo "Response: " . htmlspecialchars($response) . "<br>";
    
    if ($httpCode !== 200) {
        echo "Error: Embeddings API key may be invalid or expired.<br>";
        return false;
    }
    
    $responseData = json_decode($response, true);
    
    if (isset($responseData['data'][0]['embedding'])) {
        echo "Success! Embeddings API key is working.<br>";
        echo "Embedding dimensions: " . count($responseData['data'][0]['embedding']) . "<br>";
        return true;
    }
    
    echo "Error: Unexpected response format.<br>";
    return false;
}

echo "Testing GLM Embeddings API...<br>";
testGLMEmbeddings();
?>