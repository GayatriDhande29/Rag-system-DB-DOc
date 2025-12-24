<?php
class DocumentManager {
    private $conn;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    public function addDocument($filename, $fileType, $filePath) {
        $stmt = $this->conn->prepare("INSERT INTO documents (filename, file_type, file_path, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("sss", $filename, $fileType, $filePath);
        
        if ($stmt->execute()) {
            return $stmt->insert_id;
        } else {
            return false;
        }
    }
    
    public function addDocumentChunk($documentId, $text, $embedding) {
        $stmt = $this->conn->prepare("INSERT INTO document_chunks (document_id, text, embedding, created_at) VALUES (?, ?, ?, NOW())");
        $embeddingJson = json_encode($embedding);
        $stmt->bind_param("iss", $documentId, $text, $embeddingJson);
        
        return $stmt->execute();
    }
    
    public function getAllDocuments() {
        $result = $this->conn->query("SELECT * FROM documents ORDER BY created_at DESC");
        $documents = [];
        
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $documents[] = $row;
            }
        }
        
        return $documents;
    }
    
    public function getAllDocumentChunks() {
        $result = $this->conn->query("SELECT dc.id, dc.document_id, dc.text, dc.embedding, d.filename, d.file_type 
                                     FROM document_chunks dc 
                                     JOIN documents d ON dc.document_id = d.id");
        $chunks = [];
        
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $row['embedding'] = json_decode($row['embedding'], true);
                $chunks[] = $row;
            }
        }
        
        return $chunks;
    }
    
    public function deleteDocument($documentId) {
        // First delete all chunks for this document
        $stmt = $this->conn->prepare("DELETE FROM document_chunks WHERE document_id = ?");
        $stmt->bind_param("i", $documentId);
        $stmt->execute();
        
        // Then delete the document
        $stmt = $this->conn->prepare("DELETE FROM documents WHERE id = ?");
        $stmt->bind_param("i", $documentId);
        
        if ($stmt->execute()) {
            return "Document deleted successfully";
        } else {
            return "Error deleting document: " . $this->conn->error;
        }
    }
    
    // Fixed: getDocumentChunks method to avoid reference issue
    public function getDocumentChunks($documentId) {
        $stmt = $this->conn->prepare("SELECT * FROM document_chunks WHERE document_id = ?");
        $stmt->bind_param("i", $documentId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $chunks = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $row['embedding'] = json_decode($row['embedding'], true);
                $chunks[] = $row;
            }
        }
        
        return $chunks;
    }
    
    // Fixed: getLastDocumentChunk method to avoid reference issue
    public function getLastDocumentChunk($documentId) {
        $stmt = $this->conn->prepare("SELECT * FROM document_chunks WHERE document_id = ? ORDER BY id DESC LIMIT 1");
        $stmt->bind_param("i", $documentId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result) {
            $row = $result->fetch_assoc();
            if ($row) {
                $row['embedding'] = json_decode($row['embedding'], true);
                return $row;
            }
        }
        
        return null;
    }
}
?>