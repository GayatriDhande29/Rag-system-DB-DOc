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
    if (isset($_POST['ingest']) && isset($_FILES['document'])) {
        try {
            // Handle document upload
            $uploadDir = __DIR__ . '/uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $filename = basename($_FILES['document']['name']);
            $uploadFile = $uploadDir . $filename;
            
            if (move_uploaded_file($_FILES['document']['tmp_name'], $uploadFile)) {
                $result = $rag->ingestDocument($uploadFile, $filename);
                $message = "Document ingested successfully: $result";
            } else {
                $message = "Error uploading file: " . $_FILES['document']['error'];
            }
        } catch (Exception $e) {
            $message = "Error: " . $e->getMessage();
        }
    } 
    // Handle database ingestion
    elseif (isset($_POST['ingest_database'])) {
        try {
            $query = $_POST['db_query'] ?? '';
            $documentName = $_POST['db_document_name'] ?? 'Database Data';
            
            if (empty($query)) {
                $message = "Please provide a SQL query";
            } else {
                // Get database connection details
                $dbHost = $rag->db->getHost();
                $dbName = $rag->db->getDbName();
                $dbUser = $rag->db->getUsername();
                $dbPass = $rag->db->getPassword();
                
                $result = $rag->ingestDatabase($dbHost, $dbName, $dbUser, $dbPass, $query, $documentName);
                $message = "Database ingested successfully: $result";
            }
        } catch (Exception $e) {
            $message = "Database ingestion error: " . $e->getMessage();
        }
    }
    elseif (isset($_POST['query']) && !empty($_POST['question'])) {
        $queryType = $_POST['query_type'] ?? 'rag';
        
        switch ($queryType) {
            case 'general':
                $answer = $rag->generalQuery($_POST['question']);
                break;
            case 'hybrid':
                $answer = $rag->queryWithHistory($_POST['question']);
                break;
            case 'rag':
            default:
                $answer = $rag->queryWithHistory($_POST['question']);
                break;
        }
        
        // Get conversation history
        $conversations = $rag->getConversationManager()->getAllConversations();
        if(!empty($conversations)) {
            $conversation_id = $conversations[0]['id'];
            $conversation_history = $rag->getConversationManager()->getConversationMessages($conversation_id);
        }
    } elseif (isset($_POST['delete_document'])) {
        $document_id = $_POST['document_id'];
        $result = $rag->deleteDocument($document_id);
        $message = $result;
    }
}

// Get all documents
$documents = $rag->getAllDocuments();

// Get all conversations
$conversations = $rag->getConversationManager()->getAllConversations();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document RAG System</title>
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
        .radio-group {
            margin: 10px 0;
        }
        .radio-option {
            margin-bottom: 8px;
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
        .delete-btn {
            background-color: #e74c3c;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.8em;
        }
        .delete-btn:hover {
            background-color: #c0392b;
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
        .document-list {
            list-style-type: none;
            padding: 0;
        }
        .document-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            border-bottom: 1px solid #eee;
        }
        .document-item:last-child {
            border-bottom: none;
        }
        .document-info {
            flex-grow: 1;
        }
        .document-actions {
            margin-left: 10px;
        }
        .document-type {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 0.8em;
            font-weight: bold;
            margin-right: 5px;
        }
        .type-document {
            background-color: #e3f2fd;
            color: #0d47a1;
        }
        .type-database {
            background-color: #e8f5e9;
            color: #2e7d32;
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
        .db-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #4a6fa5;
            text-decoration: none;
            font-weight: bold;
        }
        .db-link:hover {
            text-decoration: underline;
        }
        .db-section {
            background-color: #f0f8ff;
            border-left: 4px solid #4a6fa5;
        }
        .db-example {
            background-color: #f5f5f5;
            padding: 10px;
            border-radius: 4px;
            font-family: monospace;
            margin: 10px 0;
            font-size: 0.9em;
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
    <h1>Document RAG System</h1>
    
    <a href="database_queries.php" class="db-link">→ Go to Database Query System</a>
    
    <?php if ($message): ?>
        <div class="message"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    
    <div class="container">
        <div class="left-panel">
            <div class="section">
                <h2>Your Knowledge Base</h2>
                <?php if (empty($documents)): ?>
                    <p>No documents or database content uploaded yet.</p>
                <?php else: ?>
                    <ul class="document-list">
                        <?php foreach ($documents as $document): ?>
                            <li class="document-item">
                                <div class="document-info">
                                    <span class="document-type <?php echo ($document['file_type'] == 'database') ? 'type-database' : 'type-document'; ?>">
                                        <?php echo ($document['file_type'] == 'database') ? 'DB' : 'DOC'; ?>
                                    </span>
                                    <strong><?php echo htmlspecialchars($document['filename']); ?></strong>
                                    <div style="font-size: 0.9em; color: #666;">
                                        Type: <?php echo htmlspecialchars($document['file_type']); ?> | 
                                        Uploaded: <?php echo date('M d, Y', strtotime($document['created_at'])); ?>
                                    </div>
                                </div>
                                <div class="document-actions">
                                    <form method="post" style="display: inline;">
                                        <input type="hidden" name="document_id" value="<?php echo $document['id']; ?>">
                                        <button type="submit" name="delete_document" class="delete-btn">Delete</button>
                                    </form>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                
                <h3>Upload New Document</h3>
                <form method="post" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="document">Select Document:</label>
                        <input type="file" name="document" id="document" accept=".txt,.pdf,.docx,.html,.htm,.md" required>
                    </div>
                    <button type="submit" name="ingest">Upload Document</button>
                </form>
                
                <!-- Database Ingestion Section -->
                <h3>Ingest Database Content</h3>
                <div class="db-section">
                    <div class="info-box">
                        <strong>Database Ingestion:</strong><br>
                        Enter a SQL query to ingest database results as part of your knowledge base. The system will process the results and make them searchable along with your documents.
                    </div>
                    
                    <form method="post">
                        <div class="form-group">
                            <label for="db_document_name">Document Name:</label>
                            <input type="text" name="db_document_name" id="db_document_name" value="Database Data" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="db_query">SQL Query:</label>
                            <textarea name="db_query" id="db_query" rows="4" required placeholder="SELECT * FROM table_name WHERE condition"></textarea>
                        </div>
                        
                        <div class="db-example">
                            Example: SELECT * FROM products LIMIT 100<br>
                            This will ingest the first 100 products from your database.
                        </div>
                        
                        <button type="submit" name="ingest_database">Ingest Database</button>
                    </form>
                </div>
            </div>
            
            <div class="section">
                <h2>Ask a Question</h2>
                <div class="info-box">
                    <strong>How to use:</strong><br>
                    • <strong>Use knowledge base</strong> - Answers based on your uploaded documents and ingested database content<br>
                    • <strong>Use general knowledge</strong> - Answers using GLM's general knowledge<br>
                    • <strong>Automatically decide</strong> - System chooses best approach (recommended)
                </div>
                
                <form method="post">
                    <div class="form-group">
                        <label for="question">Your Question:</label>
                        <input type="text" name="question" id="question" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Answer Source:</label>
                        <div class="radio-group">
                            <div class="radio-option">
                                <input type="radio" name="query_type" value="rag" checked id="rag_query">
                                <label for="rag_query" style="display: inline;">Use knowledge base</label>
                            </div>
                            <div class="radio-option">
                                <input type="radio" name="query_type" value="general" id="general_query">
                                <label for="general_query" style="display: inline;">Use general knowledge only</label>
                            </div>
                            <div class="radio-option">
                                <input type="radio" name="query_type" value="hybrid" id="hybrid_query">
                                <label for="hybrid_query" style="display: inline;">Automatically decide (recommended)</label>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" name="query">Get Answer</button>
                </form>
            </div>
        </div>
        
        <div class="right-panel">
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