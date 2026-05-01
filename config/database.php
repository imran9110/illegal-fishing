<?php
/**
 * Database Configuration Module
 * Blue Wardens - Illegal Fishing Prevention System
 */

// Prevent direct access
if (!defined('DB_CONFIG_LOADED')) {
    define('DB_CONFIG_LOADED', true);
}

// ============================================
// DATABASE CONFIGURATION CONSTANTS
// ============================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'illegal_fishing');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_PORT', 3306);
define('DB_CHARSET', 'utf8mb4');

// Database connection options
define('DB_OPTIONS', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
]);

// ============================================
// DATABASE CONNECTION CLASS
// ============================================

class Database {
    private static $connection = null;
    private static $error = null;
    private static $connected = false;
    
    private function __construct() {}
    
    public static function getConnection() {
        if (self::$connection !== null) {
            return self::$connection;
        }
        
        try {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            self::$connection = new PDO($dsn, DB_USER, DB_PASS, DB_OPTIONS);
            self::$connected = true;
            return self::$connection;
        } catch (PDOException $e) {
            self::$error = [
                'code' => $e->getCode(),
                'message' => $e->getMessage(),
                'time' => date('Y-m-d H:i:s')
            ];
            self::$connected = false;
            error_log("Database Connection Error: " . $e->getMessage());
            return false;
        }
    }
    
    public static function isConnected() {
        if (self::$connection !== null) {
            try {
                self::$connection->query("SELECT 1");
                return true;
            } catch (PDOException $e) {
                self::$connected = false;
                return false;
            }
        }
        return self::$connected;
    }
    
    public static function getError() {
        return self::$error;
    }
    
    public static function getErrorMessage() {
        if (self::$error) {
            return "[" . self::$error['code'] . "] " . self::$error['message'];
        }
        return "No error recorded.";
    }
    
    public static function executeQuery($sql, $params = []) {
        $conn = self::getConnection();
        if (!$conn) {
            return false;
        }
        
        try {
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            error_log("Query Execution Error: " . $e->getMessage());
            return false;
        }
    }
    
    public static function lastInsertId() {
        $conn = self::getConnection();
        if (!$conn) {
            return 0;
        }
        return $conn->lastInsertId();
    }
    
    public static function beginTransaction() {
        $conn = self::getConnection();
        if (!$conn) {
            return false;
        }
        return $conn->beginTransaction();
    }
    
    public static function commit() {
        $conn = self::getConnection();
        if (!$conn) {
            return false;
        }
        return $conn->commit();
    }
    
    public static function rollback() {
        $conn = self::getConnection();
        if (!$conn) {
            return false;
        }
        return $conn->rollBack();
    }
}

// ============================================
// HELPER FUNCTIONS
// ============================================

function getDBConnection() {
    return Database::getConnection();
}

function isDBConnected() {
    return Database::isConnected();
}

function dbQuery($sql, $params = []) {
    return Database::executeQuery($sql, $params);
}

function dbLastInsertId() {
    return Database::lastInsertId();
}

// ============================================
// SESSION & AUTHENTICATION FUNCTIONS
// ============================================

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true;
}

/**
 * Check if user is admin
 */
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Get current user data
 */
function getCurrentUser($conn) {
    if (!isLoggedIn()) {
        return null;
    }
    
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT id, name, email, username, location, role, status FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// ============================================
// CONNECTION TEST FUNCTION
// ============================================

function testDatabaseConnection() {
    $result = [
        'success' => false,
        'message' => '',
        'details' => []
    ];
    
    $conn = Database::getConnection();
    
    if ($conn) {
        try {
            $stmt = $conn->query("SELECT DATABASE() as db_name, NOW() as server_time, VERSION() as mysql_version");
            $info = $stmt->fetch();
            
            $result['success'] = true;
            $result['message'] = "Database connection successful!";
            $result['details'] = [
                'database' => $info['db_name'],
                'server_time' => $info['server_time'],
                'mysql_version' => $info['mysql_version']
            ];
        } catch (PDOException $e) {
            $result['message'] = "Connection established but query failed: " . $e->getMessage();
        }
    } else {
        $result['message'] = Database::getErrorMessage();
        $result['details'] = Database::getError();
    }
    
    return $result;
}
?>