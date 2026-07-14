<?php
/**
 * Department Model
 */

class DepartmentModel extends Model
{
    protected $table = 'departments';

    /**
     * Get department with head info
     */
    public function getDepartmentDetails($id)
    {
        $sql = "SELECT d.*, u.full_name as head_name, u.email as head_email
                FROM {$this->table} d
                LEFT JOIN users u ON d.head_id = u.id
                WHERE d.id = :id LIMIT 1";
        
        return $this->db->prepare($sql)
            ->bind(':id', $id)
            ->fetch();
    }

    /**
     * Get all departments with head info
     */
    public function getAllDepartmentsDetails()
    {
        $sql = "SELECT d.*, u.full_name as head_name, u.email as head_email
                FROM {$this->table} d
                LEFT JOIN users u ON d.head_id = u.id
                WHERE d.status = 'active'
                ORDER BY d.sort_order ASC, d.name ASC";
        
        return $this->db->prepare($sql)->fetchAll();
    }

    /**
     * Get department hierarchy
     */
    public function getDepartmentHierarchy()
    {
        $sql = "SELECT d.*, u.full_name as head_name
                FROM {$this->table} d
                LEFT JOIN users u ON d.head_id = u.id
                WHERE d.status = 'active'
                ORDER BY d.parent_id ASC, d.sort_order ASC";
        
        return $this->db->prepare($sql)->fetchAll();
    }

    /**
     * Get sub-departments
     */
    public function getSubDepartments($parentId)
    {
        $sql = "SELECT * FROM {$this->table} 
                WHERE parent_id = :parent_id AND status = 'active'
                ORDER BY sort_order ASC";
        
        return $this->db->prepare($sql)
            ->bind(':parent_id', $parentId)
            ->fetchAll();
    }

    /**
     * Get active departments
     */
    public function getActive()
    {
        $sql = "SELECT * FROM {$this->table} 
                WHERE status = 'active'
                ORDER BY name ASC";
        
        return $this->db->prepare($sql)->fetchAll();
    }

    /**
     * Check if department code exists
     */
    public function codeExists($code, $excludeId = null)
    {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE code = :code";
        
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
     * Get department personnel count
     */
    public function getPersonnelCount($departmentId)
    {
        $sql = "SELECT COUNT(*) as count FROM personnel 
                WHERE department_id = :department_id AND status = 'active'";
        
        $result = $this->db->prepare($sql)
            ->bind(':department_id', $departmentId)
            ->fetch();
        
        return $result['count'] ?? 0;
    }
}
?>
