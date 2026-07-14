<?php
/**
 * Database Connection Class
 * Handles all database operations using PDO
 */

class Database
{
    private static $instance = null;
    private $connection;
    private $statement;
    private $error;

    /**
     * Private constructor to prevent direct instantiation
     */
    private function __construct()
    {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, DB_OPTIONS);
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            if (APP_DEBUG) {
                die('Database Connection Error: ' . $this->error);
            }
        }
    }

    /**
     * Get singleton instance of Database
     */
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Prevent cloning
     */
    private function __clone()
    {
    }

    /**
     * Prepare a database query
     */
    public function prepare($sql)
    {
        try {
            $this->statement = $this->connection->prepare($sql);
            return $this;
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            if (APP_DEBUG) {
                throw new Exception('Database Error: ' . $this->error);
            }
            return false;
        }
    }

    /**
     * Bind parameters to the prepared statement
     */
    public function bind($param, $value, $type = null)
    {
        if (is_null($type)) {
            switch (true) {
                case is_int($value):
                    $type = PDO::PARAM_INT;
                    break;
                case is_bool($value):
                    $type = PDO::PARAM_BOOL;
                    break;
                case is_null($value):
                    $type = PDO::PARAM_NULL;
                    break;
                default:
                    $type = PDO::PARAM_STR;
            }
        }
        $this->statement->bindValue($param, $value, $type);
        return $this;
    }

    /**
     * Execute the prepared statement
     */
    public function execute()
    {
        try {
            return $this->statement->execute();
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            if (APP_DEBUG) {
                throw new Exception('Execution Error: ' . $this->error);
            }
            return false;
        }
    }

    /**
     * Get single row result
     */
    public function fetch()
    {
        if ($this->execute()) {
            return $this->statement->fetch();
        }
        return false;
    }

    /**
     * Get all results
     */
    public function fetchAll()
    {
        if ($this->execute()) {
            return $this->statement->fetchAll();
        }
        return false;
    }

    /**
     * Get row count
     */
    public function rowCount()
    {
        return $this->statement->rowCount();
    }

    /**
     * Get last inserted ID
     */
    public function lastInsertId()
    {
        return $this->connection->lastInsertId();
    }

    /**
     * Get error message
     */
    public function getError()
    {
        return $this->error;
    }

    /**
     * Begin transaction
     */
    public function beginTransaction()
    {
        return $this->connection->beginTransaction();
    }

    /**
     * Commit transaction
     */
    public function commit()
    {
        return $this->connection->commit();
    }

    /**
     * Rollback transaction
     */
    public function rollback()
    {
        return $this->connection->rollback();
    }
}
?>
