<?php
/**
 * Database Configuration
 * MySQL 5.7.44 with CIS Benchmark Security
 */

// Database credentials - CHANGE THESE FOR PRODUCTION
define('DB_HOST', 'localhost');
define('DB_NAME', 'marketplace_db');
define('DB_USER', 'marketplace_user');
define('DB_PASS', 'ChangeMeToStrongPassword123!@#');
define('DB_CHARSET', 'utf8mb4');

// Database connection class with prepared statements
class Database {
    private $conn = null;
    private static $instance = null;
    
    private function __construct() {
        try {
            // Create PDO connection with secure settings
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false, // Use real prepared statements
                PDO::ATTR_PERSISTENT => false, // Disable persistent connections for security
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
                PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false, // Set to true in production with valid cert
            ];
            
            // Enable SSL if certificates are available (CIS Benchmark requirement)
            // Uncomment and configure these in production:
            // $options[PDO::MYSQL_ATTR_SSL_CA] = '/path/to/ca.pem';
            // $options[PDO::MYSQL_ATTR_SSL_CERT] = '/path/to/client-cert.pem';
            // $options[PDO::MYSQL_ATTR_SSL_KEY] = '/path/to/client-key.pem';
            
            $this->conn = new PDO($dsn, DB_USER, DB_PASS, $options);
            
        } catch(PDOException $e) {
            // Log error securely - don't expose to user
            error_log("Database Connection Error: " . $e->getMessage());
            die("Database connection failed. Please contact administrator.");
        }
    }
    
    // Singleton pattern for single database connection
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->conn;
    }
    
    // Prevent cloning
    private function __clone() {}
    
    // Prevent unserialization
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

// Test database connection (remove in production)
function testDatabaseConnection() {
    try {
        $db = Database::getInstance();
        $conn = $db->getConnection();
        return true;
    } catch(Exception $e) {
        return false;
    }
}
?>
