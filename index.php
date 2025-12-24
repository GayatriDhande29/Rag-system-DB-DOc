<!DOCTYPE html>
<html>
<head>
    <title>Laravel RAG Assistant</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; text-align: center; }
        .options { display: flex; justify-content: center; gap: 40px; margin: 40px 0; }
        .option { 
            width: 300px; 
            padding: 30px; 
            border: 1px solid #ddd; 
            border-radius: 10px; 
            text-align: center;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .option:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .option h2 { margin-top: 0; }
        .option.ollama { border-left: 5px solid #28a745; }
        .option.openai { border-left: 5px solid #007bff; }
        .btn { 
            display: inline-block; 
            padding: 12px 24px; 
            margin-top: 20px; 
            text-decoration: none; 
            border-radius: 5px;
            font-weight: bold;
        }
        .btn.ollama { background: #28a745; color: white; }
        .btn.openai { background: #007bff; color: white; }
        .compare { margin-top: 40px; }
        .compare a { 
            display: inline-block; 
            padding: 15px 30px; 
            background: #6c757d; 
            color: white; 
            text-decoration: none; 
            border-radius: 5px;
            font-weight: bold;
        }
        .compare a:hover { background: #5a6268; }
        .features { text-align: left; margin: 20px 0; }
        .features ul { padding-left: 20px; }
        .features li { margin-bottom: 8px; }
    </style>
</head>
<body>
    <h1>Laravel RAG Assistant</h1>
    <p>Choose which AI model you'd like to use for querying Laravel documentation:</p>
    
    <div class="options">
        <div class="option ollama">
            <h2>🦙 Ollama (Local)</h2>
            <div class="features">
                <ul>
                    <li>Runs locally on your machine</li>
                    <li>Complete privacy</li>
                    <li>No ongoing costs</li>
                    <li>Uses llama3.2:latest model</li>
                </ul>
            </div>
            <a href="ollama-version/index.php" class="btn ollama">Use Ollama</a>
        </div>
        
        <div class="option openai">
            <h2>☁️ OpenAI (Cloud)</h2>
            <div class="features">
                <ul>
                    <li>Uses OpenAI's GPT models</li>
                    <li>Higher quality responses</li>
                    <li>Accessible from anywhere</li>
                    <li>API usage fees apply</li>
                </ul>
            </div>
            <a href="openai-version/index.php" class="btn openai">Use OpenAI</a>
        </div>

        <div class="option ollama">
            <h2> GLM (Zhipu glm-4-air) </h2>
            <div class="features">
                <ul>
                    <li>Uses Zhipu AI's GLM models</li>
                    <li>High-quality responses with strong multilingual support
</li>
                    <li>Accessible via API from anywhere
</li>
                    <li>Free tier available with API key</li>
                </ul>
            </div>
            <a href="php-rag-sys/index.php" class="btn ollama">Use OpenAI</a>
        </div>
    </div>
    
    
</body>
</html>