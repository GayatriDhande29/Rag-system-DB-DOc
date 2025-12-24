<?php
// Initialize RAG system
require_once 'GLMRAGSystem.php';
$rag = new GLMRAGSystem('3a2dd3cf93a640799cf03c0db71af090.8zBzCDSRru7gnjxL');

// Handle form submissions
$message = '';
$answer = '';
$conversation_id = null;
$conversation_history = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['query']) && !empty($_POST['question'])) {
        // For database queries, we'll use a special method that prioritizes direct database queries
        $answer = $rag->query($_POST['question']);
        
        // Get conversation history
        $conversations = $rag->getConversationManager()->getAllConversations();
        if(!empty($conversations)) {
            $conversation_id = $conversations[0]['id'];
            $conversation_history = $rag->getConversationManager()->getConversationMessages($conversation_id);
        }
    } elseif (isset($_POST['ingest_database'])) {
        $host = $_POST['db_host'];
        $dbname = $_POST['db_name'];
        $username = $_POST['db_username'];
        $password = $_POST['db_password'];
        $query = $_POST['db_query'];
        $documentName = $_POST['db_document_name'];
        
        try {
            $result = $rag->ingestDatabase($host, $dbname, $username, $password, $query, $documentName);
            $message = "Database ingested successfully: $result";
        } catch (Exception $e) {
            $message = "Error ingesting database: " . $e->getMessage();
        }
    }
}

// Get all conversations
$conversations = $rag->getConversationManager()->getAllConversations();

// Get database tables
$databaseTables = [];
try {
    $databaseTables = $rag->getDatabaseTables();
} catch (Exception $e) {
    $message = "Error getting database tables: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Query System</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            line-height: 1.6;
            color: #333;
            background-color: #f7f7f8;
        }
        .container {
            display: flex;
            gap: 20px;
        }
        .left-panel {
            flex: 1;
            background-color: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            height: calc(100vh - 40px);
            overflow-y: auto;
        }
        .right-panel {
            flex: 1;
            background-color: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
            height: calc(100vh - 40px);
        }
        h1, h2 {
            color: #333;
            border-bottom: 2px solid #4a6fa5;
            padding-bottom: 10px;
            margin-top: 0;
        }
        .section {
            margin-bottom: 30px;
            padding: 15px;
            background-color: #f9f9f9;
            border-radius: 5px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #555;
        }
        input[type="text"], input[type="file"], textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
            font-family: inherit;
        }
        input[type="text"]:focus, textarea:focus {
            outline: none;
            border-color: #4a6fa5;
            box-shadow: 0 0 0 2px rgba(74, 111, 165, 0.2);
        }
        button {
            background-color: #4a6fa5;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
            transition: background-color 0.2s;
        }
        button:hover {
            background-color: #3a5a8c;
        }
        .message {
            padding: 10px;
            margin: 10px 0;
            border-radius: 4px;
            background-color: #e8f4f8;
            border-left: 4px solid #4a6fa5;
        }
        .chat-container {
            flex-grow: 1;
            overflow-y: auto;
            padding: 20px;
            background-color: #f7f7f8;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        .chat-message {
            display: flex;
            margin-bottom: 20px;
            align-items: flex-start;
        }
        .chat-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 12px;
            font-weight: bold;
            flex-shrink: 0;
        }
        .user-avatar {
            background-color: #e3f2fd;
            color: #1976d2;
        }
        .assistant-avatar {
            background-color: #e8f5e9;
            color: #388e3c;
        }
        .chat-content {
            flex: 1;
            padding: 12px 16px;
            border-radius: 18px;
            max-width: 80%;
            word-wrap: break-word;
        }
        .user-message .chat-content {
            background-color: #e3f2fd;
            color: #1976d2;
            border-bottom-right-radius: 4px;
        }
        .assistant-message .chat-content {
            background-color: #e8f5e9;
            color: #388e3c;
            border-bottom-left-radius: 4px;
        }
        .message-meta {
            font-size: 0.75em;
            color: #666;
            margin-top: 4px;
            text-align: right;
        }
        .user-message .message-meta {
            text-align: right;
        }
        .assistant-message .message-meta {
            text-align: left;
        }
        .info-box {
            background-color: #f8f9fa;
            border-left: 4px solid #17a2b8;
            padding: 10px;
            margin: 15px 0;
            border-radius: 4px;
        }
        .table-list {
            list-style-type: none;
            padding: 0;
        }
        .table-item {
            padding: 10px;
            border-bottom: 1px solid #eee;
            cursor: pointer;
        }
        .table-item:hover {
            background-color: #f5f5f5;
        }
        .conversation-list {
            list-style-type: none;
            padding: 0;
            max-height: 200px;
            overflow-y: auto;
        }
        .conversation-item {
            padding: 10px;
            border-bottom: 1px solid #eee;
            cursor: pointer;
        }
        .conversation-item:hover {
            background-color: #f5f5f5;
        }
        .conversation-item.active {
            background-color: #e6f7ff;
            border-left: 3px solid #1890ff;
        }
        .schema-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .schema-table th, .schema-table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        .schema-table th {
            background-color: #f2f2f2;
        }
        .nav-menu {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 1px solid #ddd;
        }
        .nav-item {
            padding: 10px 20px;
            cursor: pointer;
            border-bottom: 2px solid transparent;
        }
        .nav-item.active {
            border-bottom-color: #4a6fa5;
            color: #4a6fa5;
            font-weight: bold;
        }
        .nav-item:hover {
            background-color: #f5f5f5;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #4a6fa5;
            text-decoration: none;
            font-weight: bold;
        }
        .back-link:hover {
            text-decoration: underline;
        }
        .example-queries {
            background-color: #f8f9fa;
            border-left: 4px solid #4a6fa5;
            padding: 10px;
            margin: 15px 0;
            border-radius: 4px;
        }
        .example-query {
            margin: 5px 0;
            padding: 5px;
            background-color: #e8f4f8;
            border-radius: 3px;
            cursor: pointer;
        }
        .example-query:hover {
            background-color: #d4e9f7;
        }
        .query-form {
            background-color: #f9f9f9;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        .query-input {
            display: flex;
            gap: 10px;
        }
        .query-input input {
            flex-grow: 1;
        }
        .empty-chat {
            text-align: center;
            color: #999;
            padding: 40px 20px;
        }
    </style>
</head>
<body>
    <a href="index.php" class="back-link">← Back to Document System</a>
    
    <h1>Database Query System</h1>
    
    <?php if ($message): ?>
        <div class="message"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    
    <div class="container">
        <div class="left-panel">
            <div class="section">
                <h2>Database Tables</h2>
                <?php if (empty($databaseTables)): ?>
                    <p>No database tables found.</p>
                <?php else: ?>
                    <ul class="table-list">
                        <?php foreach ($databaseTables as $table): ?>
                            <li class="table-item" onclick="showTableSchema('<?php echo htmlspecialchars($table); ?>')">
                                <strong><?php echo htmlspecialchars($table); ?></strong>
                                <div style="font-size: 0.9em; color: #666;">
                                    Click to view schema
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                
                <div id="schemaSection" style="margin-top: 20px; display: none;">
                    <h3>Table Schema</h3>
                    <div id="schemaContent"></div>
                </div>
            </div>
            
            <div class="section">
                <h2>Ingest Database Data</h2>
                <div class="info-box">
                    <strong>Connect to an existing database and ingest its data.</strong><br>
                    Enter the database connection details and a SELECT query to fetch data.
                </div>
                
                <form method="post" id="databaseForm">
                    <div class="form-group">
                        <label for="db_host">Host:</label>
                        <input type="text" name="db_host" id="db_host" value="127.0.0.1:3307" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="db_name">Database Name:</label>
                        <input type="text" name="db_name" id="db_name" value="company_catalog" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="db_username">Username:</label>
                        <input type="text" name="db_username" id="db_username" value="root" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="db_password">Password:</label>
                        <input type="password" name="db_password" id="db_password">
                    </div>
                    
                    <div class="form-group">
                        <label for="db_query">SQL Query (SELECT only):</label>
                        <textarea name="db_query" id="db_query" rows="4" required placeholder="SELECT * FROM table_name LIMIT 100"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="db_document_name">Document Name:</label>
                        <input type="text" name="db_document_name" id="db_document_name" value="Database Data" required>
                    </div>
                    
                    <button type="submit" name="ingest_database">Ingest Database</button>
                </form>
            </div>
        </div>
        
        <div class="right-panel">
            <h2>Database Queries</h2>
            <div class="section">
                <div class="example-queries">
                    <strong>Example Queries:</strong>
                    <div class="example-query" onclick="setQuery('How many records are in the products table?')">
                        How many records are in the products table?
                    </div>
                    <div class="example-query" onclick="setQuery('What tables are in the database?')">
                        What tables are in the database?
                    </div>
                    <div class="example-query" onclick="setQuery('Describe the products table')">
                        Describe the products table
                    </div>
                    <div class="example-query" onclick="setQuery('Show me data from the products table')">
                        Show me data from the products table
                    </div>
                </div>
                
                <form method="post">
                    <div class="form-group">
                        <label for="question">Your Question:</label>
                        <input type="text" name="question" id="question" required>
                    </div>
                    
                    <button type="submit" name="query">Query Database</button>
                </form>
            </div>
            
            <h2>Conversations</h2>
            <div class="section">
                <?php if (empty($conversations)): ?>
                    <p>No conversations yet.</p>
                <?php else: ?>
                    <ul class="conversation-list">
                        <?php foreach ($conversations as $conversation): ?>
                            <li class="conversation-item <?php echo ($conversation['id'] == $conversation_id) ? 'active' : ''; ?>">
                                <div>
                                    <strong>Conversation #<?php echo $conversation['id']; ?></strong>
                                    <div style="font-size: 0.9em; color: #666;">
                                        <?php echo $conversation['message_count']; ?> messages | 
                                        Created: <?php echo date('M d, Y H:i', strtotime($conversation['created_at'])); ?>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
            
            <h2>Current Conversation</h2>
            <div class="chat-container" id="chatContainer">
                <?php if (empty($conversation_history)): ?>
                    <div class="empty-chat">
                        No messages in this conversation yet. Ask a question to get started.
                    </div>
                <?php else: ?>
                    <?php foreach ($conversation_history as $message): ?>
                        <div class="chat-message <?php echo $message['role']; ?>-message">
                            <div class="chat-avatar <?php echo $message['role']; ?>-avatar"><?php echo $message['role'] === 'user' ? 'U' : 'AI'; ?></div>
                            <div>
                                <div class="chat-content"><?php echo nl2br(htmlspecialchars($message['content'])); ?></div>
                                <div class="message-meta"><?php echo date('M d, Y H:i', strtotime($message['timestamp'])); ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <?php if ($answer): ?>
                    <div class="chat-message assistant-message">
                        <div class="chat-avatar assistant-avatar">AI</div>
                        <div>
                            <div class="chat-content"><?php echo nl2br(htmlspecialchars($answer)); ?></div>
                            <div class="message-meta"><?php echo date('M d, Y H:i'); ?></div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="query-form">
                <form method="post">
                    <div class="query-input">
                        <input type="text" name="question" placeholder="Ask a question..." required>
                        <button type="submit" name="query">Send</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        function setQuery(question) {
            document.getElementById('question').value = question;
        }
        
        function showTableSchema(tableName) {
            // Show loading indicator
            const schemaSection = document.getElementById('schemaSection');
            const schemaContent = document.getElementById('schemaContent');
            schemaSection.style.display = 'block';
            schemaContent.innerHTML = '<p>Loading schema...</p>';
            
            // Make AJAX request to get schema
            fetch('get_table_schema.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    table: tableName
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    let html = `<h3>Table: ${data.table.name}</h3>`;
                    html += '<table class="schema-table">';
                    html += '<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>';
                    
                    data.columns.forEach(column => {
                        html += `<tr>`;
                        html += `<td>${column.Field}</td>`;
                        html += `<td>${column.Type}</td>`;
                        html += `<td>${column.Null}</td>`;
                        html += `<td>${column.Key}</td>`;
                        html += `<td>${column.Default}</td>`;
                        html += `<td>${column.Extra}</td>`;
                        html += `</tr>`;
                    });
                    
                    html += '</table>';
                    schemaContent.innerHTML = html;
                } else {
                    schemaContent.innerHTML = '<p>Error: ' + data.error + '</p>';
                }
            })
            .catch(error => {
                schemaContent.innerHTML = '<p>Error: ' + error.message + '</p>';
            });
        }
        
        // Function to scroll to the bottom of the chat container
        function scrollToBottom() {
            const chatContainer = document.getElementById('chatContainer');
            if (chatContainer) {
                chatContainer.scrollTop = chatContainer.scrollHeight;
            }
        }

        // Scroll to bottom when page loads
        window.addEventListener('load', scrollToBottom);

        // Scroll to bottom when new messages are added (using MutationObserver)
        const chatContainer = document.getElementById('chatContainer');
        if (chatContainer) {
            const observer = new MutationObserver(scrollToBottom);
            observer.observe(chatContainer, { childList: true });
        }
    </script>
</body>
</html>