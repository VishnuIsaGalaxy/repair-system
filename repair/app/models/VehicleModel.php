<?php
/**
 * Vehicle Model
 */

class VehicleModel extends Model
{
    protected $table = 'vehicles';

    /**
     * Get vehicle with details
     */
    public function getVehicleDetails($id)
    {
        $sql = "SELECT v.*, 
                p.first_name as responsible_first_name,
                p.last_name as responsible_last_name
                FROM {$this->table} v
                LEFT JOIN personnel p ON v.responsible_person_id = p.id
                WHERE v.id = :id LIMIT 1";
        
        return $this->db->prepare($sql)
            ->bind(':id', $id)
            ->fetch();
    }

    /**
     * Get active vehicles
     */
    public function getActive($limit = null)
    {
        $sql = "SELECT v.*, p.first_name as responsible_first_name
                FROM {$this->table} v
                LEFT JOIN personnel p ON v.responsible_person_id = p.id
                WHERE v.status = 'active'
                ORDER BY v.license_plate ASC";
        
        if ($limit) {
            $sql .= " LIMIT {$limit}";
        }
        
        return $this->db->prepare($sql)->fetchAll();
    }

    /**
     * Get vehicle by license plate
     */
    public function getByLicensePlate($licensePlate)
    {
        $sql = "SELECT v.*, p.first_name as responsible_first_name
                FROM {$this->table} v
                LEFT JOIN personnel p ON v.responsible_person_id = p.id
                WHERE v.license_plate = :license_plate LIMIT 1";
        
        return $this->db->prepare($sql)
            ->bind(':license_plate', $licensePlate)
            ->fetch();
    }

    /**
     * Check if license plate exists
     */
    public function licensePlateExists($licensePlate, $excludeId = null)
    {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE license_plate = :license_plate";
        
        if ($excludeId) {
            $sql .= " AND id != :id";
        }
        
        $query = $this->db->prepare($sql)->bind(':license_plate', $licensePlate);
        
        if ($excludeId) {
            $query->bind(':id', $excludeId);
        }
        
        $result = $query->fetch();
        return ($result['count'] ?? 0) > 0;
    }

    /**
     * Get vehicles needing maintenance
     */
    public function getNeedingMaintenance()
    {
        $sql = "SELECT v.*, p.first_name as responsible_first_name
                FROM {$this->table} v
                LEFT JOIN personnel p ON v.responsible_person_id = p.id
                WHERE v.status = 'maintenance'
                ORDER BY v.license_plate ASC";
        
        return $this->db->prepare($sql)->fetchAll();
    }

    /**
     * Get available vehicles for booking
     */
    public function getAvailableForBooking($bookingDate, $startTime, $endTime)
    {
        $sql = "SELECT v.*, p.first_name as responsible_first_name
                FROM {$this->table} v
                LEFT JOIN personnel p ON v.responsible_person_id = p.id
                WHERE v.status = 'active' AND v.id NOT IN (
                    SELECT vehicle_id FROM vehicle_bookings
                    WHERE booking_date = :booking_date
                    AND status != 'cancelled'
                    AND status != 'rejected'
                    AND (
                        (booking_start_time <= :start_time AND booking_end_time > :start_time) OR
                        (booking_start_time < :end_time AND booking_end_time >= :end_time) OR
                        (booking_start_time >= :start_time AND booking_end_time <= :end_time)
                    )
                )
                ORDER BY v.license_plate ASC";
        
        return $this->db->prepare($sql)
            ->bind(':booking_date', $bookingDate)
            ->bind(':start_time', $startTime)
            ->bind(':end_time', $endTime)
            ->fetchAll();
    }

    /**
     * Get vehicles with expired insurance
     */
    public function getExpiredInsurance()
    {
        $sql = "SELECT v.* FROM {$this->table} v
                WHERE v.insurance_expiry_date < CURDATE()
                AND v.status = 'active'
                ORDER BY v.license_plate ASC";
        
        return $this->db->prepare($sql)->fetchAll();
    }

    /**
     * Get total vehicle value
     */
    public function getTotalValue()
    {
        $sql = "SELECT SUM(purchase_price) as total FROM {$this->table} WHERE status = 'active'";
        $result = $this->db->prepare($sql)->fetch();
        return $result['total'] ?? 0;
    }
}
?>
