<?php
/**
 * Equipment Model
 */

class EquipmentModel extends Model
{
    protected $table = 'equipment';

    /**
     * Get equipment with details
     */
    public function getEquipmentDetails($id)
    {
        $sql = "SELECT e.*, 
                c.name as category_name,
                p.first_name as responsible_first_name,
                p.last_name as responsible_last_name
                FROM {$this->table} e
                LEFT JOIN equipment_categories c ON e.category_id = c.id
                LEFT JOIN personnel p ON e.responsible_person_id = p.id
                WHERE e.id = :id LIMIT 1";
        
        return $this->db->prepare($sql)
            ->bind(':id', $id)
            ->fetch();
    }

    /**
     * Get active equipment
     */
    public function getActive($limit = null)
    {
        $sql = "SELECT e.*, c.name as category_name
                FROM {$this->table} e
                LEFT JOIN equipment_categories c ON e.category_id = c.id
                WHERE e.status = 'active'
                ORDER BY e.equipment_code ASC";
        
        if ($limit) {
            $sql .= " LIMIT {$limit}";
        }
        
        return $this->db->prepare($sql)->fetchAll();
    }

    /**
     * Get equipment by category
     */
    public function getByCategory($categoryId)
    {
        $sql = "SELECT e.*, c.name as category_name
                FROM {$this->table} e
                LEFT JOIN equipment_categories c ON e.category_id = c.id
                WHERE e.category_id = :category_id AND e.status = 'active'
                ORDER BY e.equipment_code ASC";
        
        return $this->db->prepare($sql)
            ->bind(':category_id', $categoryId)
            ->fetchAll();
    }

    /**
     * Search equipment
     */
    public function searchEquipment($searchTerm)
    {
        $sql = "SELECT e.*, c.name as category_name
                FROM {$this->table} e
                LEFT JOIN equipment_categories c ON e.category_id = c.id
                WHERE (e.name LIKE :search OR e.equipment_code LIKE :search OR 
                       e.serial_number LIKE :search)
                AND e.status = 'active'
                ORDER BY e.equipment_code ASC
                LIMIT 50";
        
        return $this->db->prepare($sql)
            ->bind(':search', '%' . $searchTerm . '%')
            ->fetchAll();
    }

    /**
     * Check if equipment code exists
     */
    public function codeExists($code, $excludeId = null)
    {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE equipment_code = :code";
        
        if ($excludeId) {
            $sql .= " AND id != :id";
        }
        
        $query = $this->db->prepare($sql)->bind(':code', $code);
        
        if ($excludeId) {
            $query->bind(':id', $excludeId);
        }
        
        $result = $query->fetch();
        return ($result['count'] ?? 0) > 0;
    }

    /**
     * Get equipment needing repair
     */
    public function getNeedingRepair()
    {
        $sql = "SELECT e.*, c.name as category_name
                FROM {$this->table} e
                LEFT JOIN equipment_categories c ON e.category_id = c.id
                WHERE e.maintenance_status IN ('needs_repair', 'under_repair')
                AND e.status = 'active'
                ORDER BY e.equipment_code ASC";
        
        return $this->db->prepare($sql)->fetchAll();
    }

    /**
     * Get equipment value total
     */
    public function getTotalValue()
    {
        $sql = "SELECT SUM(purchase_price) as total FROM {$this->table} WHERE status = 'active'";
        $result = $this->db->prepare($sql)->fetch();
        return $result['total'] ?? 0;
    }
}
?>
