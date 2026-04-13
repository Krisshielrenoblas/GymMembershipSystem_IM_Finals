<?php
/**
 * Database Configuration and Connection
 * Uses PDO with proper error handling and SQL injection protection
 */

class Database {
    private $host = 'localhost';
    private $db_name = 'gym_membership';
    private $username = 'root';
    private $password = '';
    private $charset = 'utf8mb4';
    
    public $conn;
    
    public function getConnection() {
        $this->conn = null;
        
        try {
            // First connect without database to create it if needed
            $temp_conn = new PDO("mysql:host=" . $this->host, $this->username, $this->password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]);
            
            // Create database if it doesn't exist
            $temp_conn->exec("CREATE DATABASE IF NOT EXISTS " . $this->db_name);
            $temp_conn = null;
            
            // Now connect with database
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=" . $this->charset;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_PERSISTENT => true
            ];
            
            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
            
            // Create tables if they don't exist
            $this->createTables();
            
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }
        
        return $this->conn;
    }
    
    private function createTables() {
        try {
            // Create admins table
            $this->conn->exec("
                CREATE TABLE IF NOT EXISTS admins (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    username VARCHAR(50) UNIQUE NOT NULL,
                    password VARCHAR(255) NOT NULL,
                    email VARCHAR(100) UNIQUE NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )
            ");
            
            // Check if admin user exists
            $stmt = $this->conn->prepare("SELECT COUNT(*) FROM admins WHERE username = 'admin'");
            $stmt->execute();
            $admin_count = $stmt->fetchColumn();
            
            if ($admin_count == 0) {
                // Insert default admin
                $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
                $stmt = $this->conn->prepare("INSERT INTO admins (username, password, email) VALUES (?, ?, ?)");
                $stmt->execute(['admin', $hashed_password, 'admin@gym.com']);
            }
            
            // Create other tables
            $this->conn->exec("
                CREATE TABLE IF NOT EXISTS members (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    first_name VARCHAR(50) NOT NULL,
                    last_name VARCHAR(50) NOT NULL,
                    email VARCHAR(100) UNIQUE NOT NULL,
                    phone VARCHAR(20),
                    date_of_birth DATE,
                    address TEXT,
                    membership_type ENUM('basic', 'premium', 'vip') DEFAULT 'basic',
                    membership_start_date DATE NOT NULL,
                    membership_end_date DATE NOT NULL,
                    status ENUM('active', 'expired', 'suspended') DEFAULT 'active',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                )
            ");
            
            $this->conn->exec("
                CREATE TABLE IF NOT EXISTS membership_plans (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(50) NOT NULL,
                    type ENUM('basic', 'premium', 'vip') NOT NULL,
                    price DECIMAL(10,2) NOT NULL,
                    duration_months INT NOT NULL,
                    description TEXT,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )
            ");
            
            $this->conn->exec("
                CREATE TABLE IF NOT EXISTS payments (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    member_id INT NOT NULL,
                    amount DECIMAL(10,2) NOT NULL,
                    payment_date DATE NOT NULL,
                    payment_method ENUM('cash', 'card', 'bank_transfer') NOT NULL,
                    payment_status ENUM('pending', 'completed', 'failed') DEFAULT 'completed',
                    notes TEXT,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
                )
            ");
            
            $this->conn->exec("
                CREATE TABLE IF NOT EXISTS contact_messages (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(100) NOT NULL,
                    email VARCHAR(100) NOT NULL,
                    subject VARCHAR(200) NOT NULL,
                    message TEXT NOT NULL,
                    status ENUM('new', 'read', 'replied') DEFAULT 'new',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                )
            ");
            
        } catch(PDOException $exception) {
            // Silently continue if tables already exist
        }
    }
    
    /**
     * Prepare and execute SQL statement with parameters
     * Provides SQL injection protection through prepared statements
     */
    public function prepareAndExecute($sql, $params = []) {
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch(PDOException $exception) {
            error_log("Database Error: " . $exception->getMessage());
            throw new Exception("Database operation failed");
        }
    }
    
    /**
     * Sanitize input data
     */
    public function sanitizeInput($data) {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        return $data;
    }
    
    /**
     * Validate email format
     */
    public function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    /**
     * Hash password securely
     */
    public function hashPassword($password) {
        return password_hash($password, PASSWORD_DEFAULT);
    }
    
    /**
     * Verify password
     */
    public function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
}

/**
 * Input validation and sanitization functions
 */
class InputValidator {
    public static function validateRequired($data, $fields) {
        $errors = [];
        foreach ($fields as $field) {
            if (empty($data[$field])) {
                $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
            }
        }
        return $errors;
    }
    
    public static function validateString($value, $min = 1, $max = 255) {
        $length = strlen($value);
        return $length >= $min && $length <= $max;
    }
    
    public static function validateDate($date, $format = 'Y-m-d') {
        $d = DateTime::createFromFormat($format, $date);
        return $d && $d->format($format) === $date;
    }
    
    public static function validatePhone($phone) {
        return preg_match('/^[0-9\-\+\(\)\s]+$/', $phone) && strlen(preg_replace('/[^0-9]/', '', $phone)) >= 10;
    }
    
    public static function sanitizeString($value) {
        return filter_var($value, FILTER_SANITIZE_STRING);
    }
    
    public static function sanitizeEmail($email) {
        return filter_var($email, FILTER_SANITIZE_EMAIL);
    }
}
?>
