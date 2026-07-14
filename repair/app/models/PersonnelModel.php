<?php
/**
 * Personnel Model
 */

class PersonnelModel extends Model
{
    protected $table = 'personnel';

    /**
     * Get personnel with department and position info
     */
    public function getPersonnelDetails($id)
    {
        $sql = "SELECT p.*, 
                d.name as department_name, 
                pos.name as position_name,
                pos.level as position_level
                FROM {$this->table} p
                LEFT JOIN departments d ON p.department_id = d.id
                LEFT JOIN positions pos ON p.position_id = pos.id
                WHERE p.id = :id LIMIT 1";
        
        return $this->db->prepare($sql)
            ->bind(':id', $id)
            ->fetch();
    }

    /**
     * Get all personnel with details
     */
    public function getAllPersonnelDetails($limit = null)
    {
        $sql = "SELECT p.*, 
                d.name as department_name, 
                pos.name as position_name
                FROM {$this->table} p
                LEFT JOIN departments d ON p.department_id = d.id
                LEFT JOIN positions pos ON p.position_id = pos.id
                WHERE p.status = 'active'
                ORDER BY p.first_name ASC";
        
        if ($limit) {
            $sql .= " LIMIT {$limit}";
        }
        
        return $this->db->prepare($sql)->fetchAll();
    }

    /**
     * Get personnel by department
     */
    public function getByDepartment($departmentId)
    {
        $sql = "SELECT p.*, 
                d.name as department_name, 
                pos.name as position_name
                FROM {$this->table} p
                LEFT JOIN departments d ON p.department_id = d.id
                LEFT JOIN positions pos ON p.position_id = pos.id
                WHERE p.department_id = :department_id AND p.status = 'active'
                ORDER BY p.first_name ASC";
        
        return $this->db->prepare($sql)
            ->bind(':department_id', $departmentId)
            ->fetchAll();
    }

    /**
     * Search personnel
     */
    public function searchPersonnel($searchTerm)
    {
        $sql = "SELECT p.*, 
                d.name as department_name, 
                pos.name as position_name
                FROM {$this->table} p
                LEFT JOIN departments d ON p.department_id = d.id
                LEFT JOIN positions pos ON p.position_id = pos.id
                WHERE (p.first_name LIKE :search OR 
                       p.last_name LIKE :search OR 
                       p.id_card LIKE :search OR 
                       p.personnel_code LIKE :search OR
                       p.email LIKE :search) AND p.status = 'active'
                ORDER BY p.first_name ASC
                LIMIT 50";
        
        return $this->db->prepare($sql)
            ->bind(':search', '%' . $searchTerm . '%')
            ->fetchAll();
    }

    /**
     * Get personnel count by department
     */
    public function getCountByDepartment()
    {
        $sql = "SELECT d.id, d.name, COUNT(p.id) as count
                FROM departments d
                LEFT JOIN {$this->table} p ON d.id = p.department_id AND p.status = 'active'
                GROUP BY d.id
                ORDER BY d.name ASC";
        
        return $this->db->prepare($sql)->fetchAll();
    }

    /**
     * Get active personnel count
     */
    public function getActiveCount()
    {
        return $this->count(['status' => 'active']);
    }

    /**
     * Get personnel by position
     */
    public function getByPosition($positionId)
    {
        $sql = "SELECT p.*, 
                d.name as department_name, 
                pos.name as position_name
                FROM {$this->table} p
                LEFT JOIN departments d ON p.department_id = d.id
                LEFT JOIN positions pos ON p.position_id = pos.id
                WHERE p.position_id = :position_id AND p.status = 'active'
                ORDER BY p.first_name ASC";
        
        return $this->db->prepare($sql)
            ->bind(':position_id', $positionId)
            ->fetchAll();
    }

    /**
     * Get personnel by ID card
     */
    public function getByIdCard($idCard)
    {
        return $this->getOneWhere(['id_card' => $idCard]);
    }

    /**
     * Check if ID card exists
     */
    public function idCardExists($idCard, $excludeId = null)
    {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE id_card = :id_card";
        
        if ($excludeId) {
            $sql .= " AND id != :id";
        }
        
        $query = $this->db->prepare($sql)->bind(':id_card', $idCard);
        
        if ($excludeId) {
            $query->bind(':id', $excludeId);
        }
        
        $result = $query->fetch();
        return ($result['count'] ?? 0) > 0;
    }
}
?>
