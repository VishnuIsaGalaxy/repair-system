<?php
/**
 * Document Model
 */

class DocumentModel extends Model
{
    protected $table = 'documents';

    /**
     * Get document with details
     */
    public function getDocumentDetails($id)
    {
        $sql = "SELECT d.*, 
                c.name as category_name,
                u1.full_name as sender_name,
                u2.full_name as recipient_name
                FROM {$this->table} d
                LEFT JOIN document_categories c ON d.category_id = c.id
                LEFT JOIN users u1 ON d.sender_id = u1.id
                LEFT JOIN users u2 ON d.recipient_id = u2.id
                WHERE d.id = :id LIMIT 1";
        
        return $this->db->prepare($sql)
            ->bind(':id', $id)
            ->fetch();
    }

    /**
     * Get documents by status
     */
    public function getByStatus($status, $limit = null)
    {
        $sql = "SELECT d.*, 
                c.name as category_name,
                u1.full_name as sender_name
                FROM {$this->table} d
                LEFT JOIN document_categories c ON d.category_id = c.id
                LEFT JOIN users u1 ON d.sender_id = u1.id
                WHERE d.status = :status
                ORDER BY d.document_date DESC";
        
        if ($limit) {
            $sql .= " LIMIT {$limit}";
        }
        
        return $this->db->prepare($sql)
            ->bind(':status', $status)
            ->fetchAll();
    }

    /**
     * Get recent documents
     */
    public function getRecent($limit = 10)
    {
        $sql = "SELECT d.*, 
                c.name as category_name,
                u.full_name as sender_name
                FROM {$this->table} d
                LEFT JOIN document_categories c ON d.category_id = c.id
                LEFT JOIN users u ON d.sender_id = u.id
                ORDER BY d.created_at DESC
                LIMIT :limit";
        
        return $this->db->prepare($sql)
            ->bind(':limit', $limit, PDO::PARAM_INT)
            ->fetchAll();
    }

    /**
     * Increment download count
     */
    public function incrementDownloadCount($documentId)
    {
        $sql = "UPDATE {$this->table} SET download_count = download_count + 1 WHERE id = :id";
        return $this->db->prepare($sql)
            ->bind(':id', $documentId)
            ->execute();
    }

    /**
     * Get documents by category
     */
    public function getByCategory($categoryId)
    {
        $sql = "SELECT d.*, c.name as category_name
                FROM {$this->table} d
                LEFT JOIN document_categories c ON d.category_id = c.id
                WHERE d.category_id = :category_id
                ORDER BY d.document_date DESC";
        
        return $this->db->prepare($sql)
            ->bind(':category_id', $categoryId)
            ->fetchAll();
    }

    /**
     * Search documents
     */
    public function searchDocuments($searchTerm, $limit = 20)
    {
        $sql = "SELECT d.*, c.name as category_name
                FROM {$this->table} d
                LEFT JOIN document_categories c ON d.category_id = c.id
                WHERE (d.title LIKE :search OR d.subject LIKE :search OR d.document_number LIKE :search)
                ORDER BY d.document_date DESC
                LIMIT :limit";
        
        return $this->db->prepare($sql)
            ->bind(':search', '%' . $searchTerm . '%')
            ->bind(':limit', $limit, PDO::PARAM_INT)
            ->fetchAll();
    }

    /**
     * Check if document number exists
     */
    public function documentNumberExists($documentNumber, $excludeId = null)
    {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE document_number = :document_number";
        
        if ($excludeId) {
            $sql .= " AND id != :id";
        }
        
        $query = $this->db->prepare($sql)->bind(':document_number', $documentNumber);
        
        if ($excludeId) {
            $query->bind(':id', $excludeId);
        }
        
        $result = $query->fetch();
        return ($result['count'] ?? 0) > 0;
    }

    /**
     * Get pending documents
     */
    public function getPendingCount()
    {
        return $this->count(['status' => 'processing']);
    }
}
?>
