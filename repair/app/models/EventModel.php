<?php
/**
 * Event Model
 */

class EventModel extends Model
{
    protected $table = 'events';

    /**
     * Get event with details
     */
    public function getEventDetails($id)
    {
        $sql = "SELECT e.*, u.full_name as creator_name
                FROM {$this->table} e
                LEFT JOIN users u ON e.created_by = u.id
                WHERE e.id = :id LIMIT 1";
        
        return $this->db->prepare($sql)
            ->bind(':id', $id)
            ->fetch();
    }

    /**
     * Get events by date range
     */
    public function getByDateRange($startDate, $endDate)
    {
        $sql = "SELECT e.*, u.full_name as creator_name
                FROM {$this->table} e
                LEFT JOIN users u ON e.created_by = u.id
                WHERE e.status = 'active'
                AND DATE(e.start_date) >= :start_date
                AND DATE(e.start_date) <= :end_date
                ORDER BY e.start_date ASC";
        
        return $this->db->prepare($sql)
            ->bind(':start_date', $startDate)
            ->bind(':end_date', $endDate)
            ->fetchAll();
    }

    /**
     * Get upcoming events
     */
    public function getUpcoming($limit = 10)
    {
        $sql = "SELECT e.*, u.full_name as creator_name
                FROM {$this->table} e
                LEFT JOIN users u ON e.created_by = u.id
                WHERE e.status = 'active'
                AND e.start_date >= NOW()
                ORDER BY e.start_date ASC
                LIMIT :limit";
        
        return $this->db->prepare($sql)
            ->bind(':limit', $limit, PDO::PARAM_INT)
            ->fetchAll();
    }

    /**
     * Get past events
     */
    public function getPast($limit = 10)
    {
        $sql = "SELECT e.*, u.full_name as creator_name
                FROM {$this->table} e
                LEFT JOIN users u ON e.created_by = u.id
                WHERE e.status = 'active'
                AND e.start_date < NOW()
                ORDER BY e.start_date DESC
                LIMIT :limit";
        
        return $this->db->prepare($sql)
            ->bind(':limit', $limit, PDO::PARAM_INT)
            ->fetchAll();
    }

    /**
     * Get events by type
     */
    public function getByType($eventType)
    {
        $sql = "SELECT e.*, u.full_name as creator_name
                FROM {$this->table} e
                LEFT JOIN users u ON e.created_by = u.id
                WHERE e.event_type = :event_type
                AND e.status = 'active'
                ORDER BY e.start_date DESC";
        
        return $this->db->prepare($sql)
            ->bind(':event_type', $eventType)
            ->fetchAll();
    }

    /**
     * Get today's events
     */
    public function getToday()
    {
        $sql = "SELECT e.*, u.full_name as creator_name
                FROM {$this->table} e
                LEFT JOIN users u ON e.created_by = u.id
                WHERE e.status = 'active'
                AND DATE(e.start_date) = CURDATE()
                ORDER BY e.start_date ASC";
        
        return $this->db->prepare($sql)->fetchAll();
    }

    /**
     * Get events count by type
     */
    public function getCountByType()
    {
        $sql = "SELECT event_type, COUNT(*) as count
                FROM {$this->table}
                WHERE status = 'active'
                GROUP BY event_type
                ORDER BY count DESC";
        
        return $this->db->prepare($sql)->fetchAll();
    }
}
?>
