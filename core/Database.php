<?php

/**
 * Database Connection and Query Helper
 * Singleton pattern for consistent database access
 */
class Database 
{
    private static $instance = null;
    private $connection;
    private $config = [
        'host' => '127.0.0.1',
        'dbname' => 'firststreamline_water',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4'
    ];
    
    private function __construct() 
    {
        try {
            $dsn = "mysql:host={$this->config['host']};dbname={$this->config['dbname']};charset={$this->config['charset']}";
            
            $this->connection = new PDO($dsn, $this->config['username'], $this->config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_FOUND_ROWS => true
            ]);

            // Disable strict mode to prevent warnings from becoming errors
            $this->connection->exec("SET sql_mode = '', time_zone = '+08:00'");

        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            throw new Exception("Database connection failed");
        }
    }
    
    /**
     * Get database instance
     * 
     * @return Database
     */
    public static function getInstance() 
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Get PDO connection
     * 
     * @return PDO
     */
    public function getConnection() 
    {
        return $this->connection;
    }
    
    /**
     * Execute a SELECT query and return all results
     * 
     * @param string $sql SQL query
     * @param array $params Parameters
     * @return array Results
     */
    public function select($sql, $params = []) 
    {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Database select error: " . $e->getMessage() . " SQL: " . $sql);
            throw new Exception("Database query failed");
        }
    }
    
    /**
     * Execute a SELECT query and return single result
     * 
     * @param string $sql SQL query
     * @param array $params Parameters
     * @return array|null Single result or null
     */
    public function selectOne($sql, $params = []) 
    {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            $result = $stmt->fetch();
            return $result ?: null;
        } catch (PDOException $e) {
            error_log("Database selectOne error: " . $e->getMessage() . " SQL: " . $sql);
            throw new Exception("Database query failed");
        }
    }
    
    /**
     * Execute an INSERT query
     * 
     * @param string $table Table name
     * @param array $data Data to insert
     * @return int Last insert ID
     */
    public function insert($table, $data) 
    {
        try {
            $columns = implode(', ', array_keys($data));
            $placeholders = ':' . implode(', :', array_keys($data));
            
            $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($data);
            
            return $this->connection->lastInsertId();
        } catch (PDOException $e) {
            error_log("Database insert error: " . $e->getMessage() . " Table: " . $table);
            throw new Exception("Database insert failed: " . $e->getMessage());
        }
    }
    
    /**
     * Execute an UPDATE query
     * 
     * @param string $table Table name
     * @param array $data Data to update
     * @param string $where WHERE clause
     * @param array $whereParams WHERE parameters
     * @return int Affected rows
     */
    public function update($table, $data, $where, $whereParams = []) 
    {
        try {
            $set = [];
            foreach (array_keys($data) as $key) {
                $set[] = "{$key} = :{$key}";
            }
            $setClause = implode(', ', $set);
            
            $sql = "UPDATE {$table} SET {$setClause} WHERE {$where}";
            $stmt = $this->connection->prepare($sql);
            
            // Merge data and where parameters
            $params = array_merge($data, $whereParams);
            $stmt->execute($params);
            
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log("Database update error: " . $e->getMessage() . " Table: " . $table);
            throw new Exception("Database update failed: " . $e->getMessage());
        }
    }
    
    /**
     * Execute a DELETE query
     * 
     * @param string $table Table name
     * @param string $where WHERE clause
     * @param array $params WHERE parameters
     * @return int Affected rows
     */
    public function delete($table, $where, $params = []) 
    {
        try {
            $sql = "DELETE FROM {$table} WHERE {$where}";
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log("Database delete error: " . $e->getMessage() . " Table: " . $table);
            throw new Exception("Database delete failed");
        }
    }
    
    /**
     * Execute a custom query
     * 
     * @param string $sql SQL query
     * @param array $params Parameters
     * @return PDOStatement
     */
    public function query($sql, $params = []) 
    {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            error_log("Database query error: " . $e->getMessage() . " SQL: " . $sql);
            throw new Exception("Database query failed");
        }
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
    
    /**
     * Prepare statement
     * 
     * @param string $sql SQL query
     * @return PDOStatement
     */
    public function prepare($sql) 
    {
        return $this->connection->prepare($sql);
    }
    
    /**
     * Get last insert ID
     * 
     * @return int
     */
    public function lastInsertId() 
    {
        return $this->connection->lastInsertId();
    }
    
    /**
     * Check if table exists
     * 
     * @param string $table Table name
     * @return bool
     */
    public function tableExists($table) 
    {
        try {
            $sql = "SHOW TABLES LIKE ?";
            $stmt = $this->connection->prepare($sql);
            $stmt->execute([$table]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Get database information
     * 
     * @return array
     */
    public function getInfo() 
    {
        return [
            'host' => $this->config['host'],
            'database' => $this->config['dbname'],
            'charset' => $this->config['charset'],
            'version' => $this->connection->getAttribute(PDO::ATTR_SERVER_VERSION),
            'connection_status' => 'Connected'
        ];
    }
}