<?php
// Test script to verify GLM API key
define('GLM_API_KEY', '10536ac65e1844cd8fa4cead4e6e0ab9.IfGr4cGY8fxxm5aX');

function testGLMAPI() {
    $url = "https://open.bigmodel.cn/api/paas/v4/chat/completions";
    
    $payload = [
        'model' => 'glm-3-turbo',
        'messages' => [
            [
                'role' => 'user',
                'content' => 'Hello, this is a test message.'
            ]
        ],
        'temperature' => 0.7,
        'max_tokens' => 50,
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
        echo "Error: API key may be invalid or expired.<br>";
        return false;
    }
    
    $responseData = json_decode($response, true);
    
    if (isset($responseData['choices'][0]['message']['content'])) {
        echo "Success! API key is working.<br>";
        echo "Response: " . htmlspecialchars($responseData['choices'][0]['message']['content']) . "<br>";
        return true;
    }
    
    echo "Error: Unexpected response format.<br>";
    return false;
}

echo "Testing GLM API key...<br>";
testGLMAPI();
?>