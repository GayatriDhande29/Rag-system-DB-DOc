<?php
require_once 'Database.php';

class ConversationManager {
    private $conn;
    private $conversations_table = "conversations";
    private $messages_table = "messages";

    public function __construct($db) {
        $this->conn = $db;
    }

    // Create new conversation
    public function createConversation() {
        $query = "INSERT INTO " . $this->conversations_table . " () VALUES ()";
        $stmt = $this->conn->prepare($query);
        
        if($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    // Add message to conversation
    public function addMessage($conversation_id, $role, $content) {
        $query = "INSERT INTO " . $this->messages_table . " 
                  (conversation_id, role, content) VALUES (:conversation_id, :role, :content)";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":conversation_id", $conversation_id);
        $stmt->bindParam(":role", $role);
        $stmt->bindParam(":content", $content);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Get conversation messages
    public function getConversationMessages($conversation_id) {
        $query = "SELECT * FROM " . $this->messages_table . " 
                  WHERE conversation_id = :conversation_id ORDER BY timestamp ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":conversation_id", $conversation_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get all conversations
    public function getAllConversations() {
        $query = "SELECT c.*, 
                         (SELECT COUNT(*) FROM " . $this->messages_table . " 
                          WHERE conversation_id = c.id) as message_count
                  FROM " . $this->conversations_table . " c
                  ORDER BY c.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>