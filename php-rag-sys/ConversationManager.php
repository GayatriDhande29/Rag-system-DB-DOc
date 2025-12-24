<?php
class ConversationManager {
    private $conn;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    public function createConversation() {
        $stmt = $this->conn->prepare("INSERT INTO conversations (created_at) VALUES (NOW())");
        $stmt->execute();
        
        return $this->conn->lastInsertId();
    }
    
    public function addMessage($conversationId, $role, $content) {
        $stmt = $this->conn->prepare("INSERT INTO messages (conversation_id, role, content, timestamp) VALUES (?, ?, ?, NOW())");
        return $stmt->execute([$conversationId, $role, $content]);
    }
    
    public function getConversationMessages($conversationId) {
        $stmt = $this->conn->prepare("SELECT * FROM messages WHERE conversation_id = ? ORDER BY timestamp ASC");
        $stmt->execute([$conversationId]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getAllConversations() {
        $stmt = $this->conn->query("SELECT c.*, COUNT(m.id) as message_count 
                                     FROM conversations c 
                                     LEFT JOIN messages m ON c.id = m.conversation_id 
                                     GROUP BY c.id 
                                     ORDER BY c.created_at DESC");
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>