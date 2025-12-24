<?php
class DocumentManager {
    private $conn;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    public function addDocument($filename, $fileType, $filePath) {
        $stmt = $this->conn->prepare("INSERT INTO documents (filename, file_type, file_path, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$filename, $fileType, $filePath]);
        
        return $this->conn->lastInsertId();
    }
    
    public function addDocumentChunk($documentId, $text, $embedding) {
        // First, let's check what columns exist in the document_chunks table
        $columns = [];
        $result = $this->conn->query("SHOW COLUMNS FROM document_chunks");
        if ($result) {
            while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
                $columns[] = $row['Field'];
            }
        }
        
        // Determine the correct column name for text content
        $textColumn = in_array('text', $columns) ? 'text' : (in_array('content', $columns) ? 'content' : 'chunk_text');
        
        $stmt = $this->conn->prepare("INSERT INTO document_chunks (document_id, $textColumn, embedding, created_at) VALUES (?, ?, ?, NOW())");
        $embeddingJson = json_encode($embedding);
        $stmt->execute([$documentId, $text, $embeddingJson]);
        
        return $stmt->rowCount() > 0;
    }
    
    public function getAllDocuments() {
        $stmt = $this->conn->query("SELECT * FROM documents ORDER BY created_at DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getAllDocumentChunks() {
        // First, let's check what columns exist in the document_chunks table
        $columns = [];
        $result = $this->conn->query("SHOW COLUMNS FROM document_chunks");
        if ($result) {
            while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
                $columns[] = $row['Field'];
            }
        }
        
        // Determine the correct column name for text content
        $textColumn = in_array('text', $columns) ? 'text' : (in_array('content', $columns) ? 'content' : 'chunk_text');
        
        // Use the correct column name in the query
        $stmt = $this->conn->query("SELECT dc.id, dc.document_id, dc.$textColumn as content, dc.embedding, d.filename, d.file_type 
                                     FROM document_chunks dc 
                                     JOIN documents d ON dc.document_id = d.id");
        
        $chunks = [];
        if ($stmt) {
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $row['embedding'] = json_decode($row['embedding'], true);
                $chunks[] = $row;
            }
        }
        
        return $chunks;
    }
    
    public function deleteDocument($documentId) {
        // First delete all chunks for this document
        $stmt = $this->conn->prepare("DELETE FROM document_chunks WHERE document_id = ?");
        $stmt->execute([$documentId]);
        
        // Then delete the document
        $stmt = $this->conn->prepare("DELETE FROM documents WHERE id = ?");
        $stmt->execute([$documentId]);
        
        return $stmt->rowCount() > 0 ? "Document deleted successfully" : "Error deleting document";
    }
    
    public function getDocumentChunks($documentId) {
        // First, let's check what columns exist in the document_chunks table
        $columns = [];
        $result = $this->conn->query("SHOW COLUMNS FROM document_chunks");
        if ($result) {
            while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
                $columns[] = $row['Field'];
            }
        }
        
        // Determine the correct column name for text content
        $textColumn = in_array('text', $columns) ? 'text' : (in_array('content', $columns) ? 'content' : 'chunk_text');
        
        $stmt = $this->conn->prepare("SELECT * FROM document_chunks WHERE document_id = ?");
        $stmt->execute([$documentId]);
        
        $chunks = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $row['embedding'] = json_decode($row['embedding'], true);
            $chunks[] = $row;
        }
        
        return $chunks;
    }
    
    public function getLastDocumentChunk($documentId) {
        // First, let's check what columns exist in the document_chunks table
        $columns = [];
        $result = $this->conn->query("SHOW COLUMNS FROM document_chunks");
        if ($result) {
            while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
                $columns[] = $row['Field'];
            }
        }
        
        // Determine the correct column name for text content
        $textColumn = in_array('text', $columns) ? 'text' : (in_array('content', $columns) ? 'content' : 'chunk_text');
        
        $stmt = $this->conn->prepare("SELECT * FROM document_chunks WHERE document_id = ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$documentId]);
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $row['embedding'] = json_decode($row['embedding'], true);
            return $row;
        }
        
        return null;
    }
}
?>