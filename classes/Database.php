<?php
/**
 * Database Class
 * Sport Center Management System
 * 
 * This class handles database connections and operations using PDO
 * with prepared statements to prevent SQL injection.
 */

class Database {
    // Database connection parameters
    private $host;
    private $db_name;
    private $username;
    private $password;
    private $charset;
    
    // PDO instance
    private $conn;
    
    // Query debug information
    private $lastQuery;
    private $queryCount = 0;
    private $queryLog = [];
    
    // Singleton instance
    private static $instance = null;
    
    // Constructor with database connection
    private function __construct() {
        // Set database credentials from config
        $this->host = DB_HOST;
        $this->db_name = DB_NAME;
        $this->username = DB_USER;
        $this->password = DB_PASS;
        $this->charset = DB_CHARSET;
        
        // Create database connection
        $this->getConnection();
    }
    
    // Get singleton instance
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }
    
    // Get database connection
    public function getConnection() {
        $this->conn = null;
        
        try {
            // Create DSN (Data Source Name)
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=" . $this->charset;
            
            // PDO options
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_PERSISTENT         => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . $this->charset
            ];
            
            // Create PDO instance
            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
            
            // Set additional attributes
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_STRINGIFY_FETCHES, false);
            
        } catch (PDOException $exception) {
            // Log error and display user-friendly message
            error_log("Database Connection Error: " . $exception->getMessage());
            
            if (DISPLAY_ERRORS) {
                die("Database connection failed: " . $exception->getMessage());
            } else {
                die("Database connection failed. Please try again later or contact the administrator.");
            }
        }
        
        return $this->conn;
    }
    
    // Execute a query with parameters
    public function executeQuery($sql, $params = []) {
        try {
            $stmt = $this->conn->prepare($sql);
            
            // Log the query for debugging
            $this->lastQuery = $sql;
            $this->queryCount++;
            $this->queryLog[] = [
                'query' => $sql,
                'params' => $params,
                'timestamp' => microtime(true)
            ];
            
            // Execute with parameters
            $stmt->execute($params);
            
            return $stmt;
            
        } catch (PDOException $e) {
            // Log detailed error information
            error_log("Query Execution Error: " . $e->getMessage() . " SQL: " . $sql);
            
            if (DISPLAY_ERRORS) {
                throw new Exception("Database query error: " . $e->getMessage());
            } else {
                throw new Exception("Database error occurred.");
            }
        }
    }
    
    // Get a single row
    public function getSingle($sql, $params = []) {
        $stmt = $this->executeQuery($sql, $params);
        return $stmt->fetch();
    }
    
    // Get multiple rows
    public function getMultiple($sql, $params = []) {
        $stmt = $this->executeQuery($sql, $params);
        return $stmt->fetchAll();
    }
    
    // Insert data and return last insert ID
    public function insert($sql, $params = []) {
        $this->executeQuery($sql, $params);
        return $this->conn->lastInsertId();
    }
    
    // Update data and return affected rows
    public function update($sql, $params = []) {
        $stmt = $this->executeQuery($sql, $params);
        return $stmt->rowCount();
    }
    
    // Delete data and return affected rows
    public function delete($sql, $params = []) {
        $stmt = $this->executeQuery($sql, $params);
        return $stmt->rowCount();
    }
    
    // Check if a table exists
    public function tableExists($tableName) {
        try {
            $result = $this->conn->query("SELECT 1 FROM $tableName LIMIT 1");
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
    
    // Get database version
    public function getVersion() {
        try {
            $stmt = $this->conn->query("SELECT VERSION() as version");
            $result = $stmt->fetch();
            return $result['version'];
        } catch (Exception $e) {
            return "Unknown";
        }
    }
    
    // Begin transaction
    public function beginTransaction() {
        return $this->conn->beginTransaction();
    }
    
    // Commit transaction
    public function commit() {
        return $this->conn->commit();
    }
    
    // Rollback transaction
    public function rollBack() {
        return $this->conn->rollBack();
    }
    
    // Check if in transaction
    public function inTransaction() {
        return $this->conn->inTransaction();
    }
    
    // Get last insert ID
    public function lastInsertId() {
        return $this->conn->lastInsertId();
    }
    
    // Get number of affected rows from last operation
    public function rowCount() {
        return $this->conn->rowCount();
    }
    
    // Quote string for safe use in queries
    public function quote($string) {
        return $this->conn->quote($string);
    }
    
    // Get query count
    public function getQueryCount() {
        return $this->queryCount;
    }
    
    // Get last query
    public function getLastQuery() {
        return $this->lastQuery;
    }
    
    // Get query log
    public function getQueryLog() {
        return $this->queryLog;
    }
    
    // Clear query log
    public function clearQueryLog() {
        $this->queryLog = [];
        $this->queryCount = 0;
    }
    
    // Backup database (basic implementation)
    public function backup($backupPath = '../backups/') {
        // Create backup directory if it doesn't exist
        if (!file_exists($backupPath)) {
            mkdir($backupPath, 0755, true);
        }
        
        $backupFile = $backupPath . 'backup-' . $this->db_name . '-' . date("Y-m-d-H-i-s") . '.sql';
        
        // Get all tables
        $tables = [];
        $stmt = $this->conn->query("SHOW TABLES");
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            $tables[] = $row[0];
        }
        
        // Initialize backup content
        $content = "";
        
        foreach ($tables as $table) {
            // Add drop table statement
            $content .= "DROP TABLE IF EXISTS `$table`;\n";
            
            // Get create table statement
            $stmt = $this->conn->query("SHOW CREATE TABLE `$table`");
            $row = $stmt->fetch();
            $content .= $row['Create Table'] . ";\n\n";
            
            // Get table data
            $stmt = $this->conn->query("SELECT * FROM `$table`");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $keys = array_map([$this->conn, 'quote'], array_keys($row));
                $values = array_map([$this->conn, 'quote'], array_values($row));
                
                $content .= "INSERT INTO `$table` (`" . implode('`,`', $keys) . "`) VALUES ('" . implode("','", $values) . "');\n";
            }
            
            $content .= "\n";
        }
        
        // Write to file
        if (file_put_contents($backupFile, $content)) {
            return $backupFile;
        } else {
            return false;
        }
    }
    
    // Optimize tables
    public function optimizeTables() {
        try {
            $tables = [];
            $stmt = $this->conn->query("SHOW TABLES");
            while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
                $tables[] = $row[0];
            }
            
            foreach ($tables as $table) {
                $this->conn->exec("OPTIMIZE TABLE `$table`");
            }
            
            return true;
        } catch (Exception $e) {
            error_log("Table optimization failed: " . $e->getMessage());
            return false;
        }
    }
    
    // Check database health
    public function checkHealth() {
        $health = [
            'status' => 'healthy',
            'version' => $this->getVersion(),
            'tables' => [],
            'size' => 0
        ];
        
        try {
            // Check table status
            $stmt = $this->conn->query("SHOW TABLE STATUS");
            $tables = $stmt->fetchAll();
            
            foreach ($tables as $table) {
                $health['tables'][] = [
                    'name' => $table['Name'],
                    'rows' => $table['Rows'],
                    'size' => $table['Data_length'] + $table['Index_length'],
                    'engine' => $table['Engine']
                ];
                
                $health['size'] += $table['Data_length'] + $table['Index_length'];
            }
            
            // Convert size to MB
            $health['size'] = round($health['size'] / (1024 * 1024), 2);
            
        } catch (Exception $e) {
            $health['status'] = 'unhealthy';
            $health['error'] = $e->getMessage();
        }
        
        return $health;
    }
    
    // Close connection
    public function close() {
        $this->conn = null;
        self::$instance = null;
    }
    
    // Prevent cloning
    private function __clone() {}
    
    // Prevent unserializing
    public function __wakeup() {}
    
    // Destructor
    public function __destruct() {
        $this->close();
    }
}

// Helper functions for easy database access

/**
 * Get database instance
 */
function getDB() {
    return Database::getInstance();
}

/**
 * Execute a query and return results
 */
function db_query($sql, $params = []) {
    $db = Database::getInstance();
    return $db->executeQuery($sql, $params);
}

/**
 * Get single row
 */
function db_get_single($sql, $params = []) {
    $db = Database::getInstance();
    return $db->getSingle($sql, $params);
}

/**
 * Get multiple rows
 */
function db_get_multiple($sql, $params = []) {
    $db = Database::getInstance();
    return $db->getMultiple($sql, $params);
}

/**
 * Insert data and return ID
 */
function db_insert($sql, $params = []) {
    $db = Database::getInstance();
    return $db->insert($sql, $params);
}

/**
 * Update data and return affected rows
 */
function db_update($sql, $params = []) {
    $db = Database::getInstance();
    return $db->update($sql, $params);
}

/**
 * Delete data and return affected rows
 */
function db_delete($sql, $params = []) {
    $db = Database::getInstance();
    return $db->delete($sql, $params);
}

/**
 * Begin transaction
 */
function db_begin_transaction() {
    $db = Database::getInstance();
    return $db->beginTransaction();
}

/**
 * Commit transaction
 */
function db_commit() {
    $db = Database::getInstance();
    return $db->commit();
}

/**
 * Rollback transaction
 */
function db_rollback() {
    $db = Database::getInstance();
    return $db->rollBack();
}

?>