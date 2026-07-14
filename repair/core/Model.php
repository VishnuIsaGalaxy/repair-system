<?php
/**
 * Base Model Class
 * All models should extend this class
 */

abstract class Model
{
    protected $db;
    protected $table;
    protected $primaryKey = 'id';

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Get all records
     */
    public function getAll($orderBy = 'id DESC', $limit = null)
    {
        $sql = "SELECT * FROM {$this->table} ORDER BY {$orderBy}";

        if ($limit) {
            $sql .= " LIMIT {$limit}";
        }

        return $this->db->prepare($sql)->fetchAll();
    }

    /**
     * Get record by ID
     */
    public function getById($id)
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = :id LIMIT 1";
        return $this->db->prepare($sql)
            ->bind(':id', $id)
            ->fetch();
    }

    /**
     * Get records by condition
     */
    public function getWhere($conditions = [], $orderBy = 'id DESC', $limit = null)
    {
        $sql = "SELECT * FROM {$this->table}";

        if (!empty($conditions)) {
            $where = [];
            foreach ($conditions as $key => $value) {
                $where[] = "{$key} = :{$key}";
            }
            $sql .= " WHERE " . implode(' AND ', $where);
        }

        $sql .= " ORDER BY {$orderBy}";

        if ($limit) {
            $sql .= " LIMIT {$limit}";
        }

        $query = $this->db->prepare($sql);

        if (!empty($conditions)) {
            foreach ($conditions as $key => $value) {
                $query->bind(':' . $key, $value);
            }
        }

        return $query->fetchAll();
    }

    /**
     * Get single record by conditions
     */
    public function getOneWhere($conditions = [])
    {
        $sql = "SELECT * FROM {$this->table}";

        if (!empty($conditions)) {
            $where = [];
            foreach ($conditions as $key => $value) {
                $where[] = "{$key} = :{$key}";
            }
            $sql .= " WHERE " . implode(' AND ', $where);
        }

        $sql .= " LIMIT 1";

        $query = $this->db->prepare($sql);

        if (!empty($conditions)) {
            foreach ($conditions as $key => $value) {
                $query->bind(':' . $key, $value);
            }
        }

        return $query->fetch();
    }

    /**
     * Create new record
     */
    public function create($data)
    {
        $columns = array_keys($data);
        $placeholders = array_map(fn($col) => ":{$col}", $columns);

        $sql = "INSERT INTO {$this->table} (" . implode(', ', $columns) . ") 
                VALUES (" . implode(', ', $placeholders) . ")";

        $query = $this->db->prepare($sql);

        foreach ($data as $key => $value) {
            $query->bind(':' . $key, $value);
        }

        if ($query->execute()) {
            return $this->db->lastInsertId();
        }

        return false;
    }

    /**
     * Update record
     */
    public function update($id, $data)
    {
        $updates = [];
        foreach (array_keys($data) as $key) {
            $updates[] = "{$key} = :{$key}";
        }

        $sql = "UPDATE {$this->table} SET " . implode(', ', $updates) . 
               " WHERE {$this->primaryKey} = :id";

        $query = $this->db->prepare($sql);
        $query->bind(':id', $id);

        foreach ($data as $key => $value) {
            $query->bind(':' . $key, $value);
        }

        return $query->execute();
    }

    /**
     * Delete record
     */
    public function delete($id)
    {
        $sql = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = :id";
        return $this->db->prepare($sql)
            ->bind(':id', $id)
            ->execute();
    }

    /**
     * Count total records
     */
    public function count($conditions = [])
    {
        $sql = "SELECT COUNT(*) as total FROM {$this->table}";

        if (!empty($conditions)) {
            $where = [];
            foreach ($conditions as $key => $value) {
                $where[] = "{$key} = :{$key}";
            }
            $sql .= " WHERE " . implode(' AND ', $where);
        }

        $query = $this->db->prepare($sql);

        if (!empty($conditions)) {
            foreach ($conditions as $key => $value) {
                $query->bind(':' . $key, $value);
            }
        }

        $result = $query->fetch();
        return $result['total'] ?? 0;
    }

    /**
     * Search records
     */
    public function search($searchTerm, $searchColumns = [], $limit = 20)
    {
        if (empty($searchColumns)) {
            throw new Exception("Search columns must be specified");
        }

        $where = [];
        foreach ($searchColumns as $column) {
            $where[] = "{$column} LIKE :search";
        }

        $sql = "SELECT * FROM {$this->table} WHERE " . implode(' OR ', $where) . " LIMIT {$limit}";

        $query = $this->db->prepare($sql);
        $query->bind(':search', '%' . $searchTerm . '%');

        return $query->fetchAll();
    }

    /**
     * Get paginated results
     */
    public function paginate($page = 1, $perPage = RECORDS_PER_PAGE, $conditions = [])
    {
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT * FROM {$this->table}";

        if (!empty($conditions)) {
            $where = [];
            foreach ($conditions as $key => $value) {
                $where[] = "{$key} = :{$key}";
            }
            $sql .= " WHERE " . implode(' AND ', $where);
        }

        $sql .= " ORDER BY id DESC LIMIT {$offset}, {$perPage}";

        $query = $this->db->prepare($sql);

        if (!empty($conditions)) {
            foreach ($conditions as $key => $value) {
                $query->bind(':' . $key, $value);
            }
        }

        $data = $query->fetchAll();
        $total = $this->count($conditions);

        return [
            'data' => $data,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => ceil($total / $perPage),
        ];
    }

    /**
     * Set table name
     */
    protected function setTable($table)
    {
        $this->table = $table;
    }
}
?>
