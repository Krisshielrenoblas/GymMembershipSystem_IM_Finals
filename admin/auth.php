<?php
/**
 * Admin Authentication System
 * Handles login, logout, and session management for administrators
 */

session_start();
require_once __DIR__ . '/../config/database.php';

class AdminAuth {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    /**
     * Admin login with SQL injection protection
     */
    public function login($username, $password) {
        try {
            // Prepare statement to prevent SQL injection
            $sql = "SELECT id, username, password, email FROM admins WHERE username = :username LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':username', $username, PDO::PARAM_STR);
            $stmt->execute();
            
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($admin && password_verify($password, $admin['password'])) {
                // Regenerate session ID to prevent session fixation
                session_regenerate_id(true);
                
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['login_time'] = time();
                $_SESSION['is_admin'] = true;
                
                return true;
            }
            
            return false;
            
        } catch(PDOException $exception) {
            error_log("Login error: " . $exception->getMessage());
            return false;
        }
    }
    
    /**
     * Check if admin is logged in
     */
    public function isLoggedIn() {
        return isset($_SESSION['admin_id']) && 
               isset($_SESSION['is_admin']) && 
               $_SESSION['is_admin'] === true;
    }
    
    /**
     * Require admin authentication
     */
    public function requireAuth() {
        if (!$this->isLoggedIn()) {
            header('Location: login.php');
            exit();
        }
    }
    
    /**
     * Logout admin
     */
    public function logout() {
        // Unset all session variables
        $_SESSION = array();
        
        // Destroy the session
        session_destroy();
        
        // Delete session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        header('Location: login.php');
        exit();
    }
    
    /**
     * Get current admin info
     */
    public function getCurrentAdmin() {
        if ($this->isLoggedIn()) {
            return [
                'id' => $_SESSION['admin_id'],
                'username' => $_SESSION['admin_username'],
                'email' => $_SESSION['admin_email']
            ];
        }
        return null;
    }
    
    /**
     * Check session timeout (30 minutes)
     */
    public function checkSessionTimeout() {
        if ($this->isLoggedIn()) {
            $timeout = 30 * 60; // 30 minutes
            if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > $timeout)) {
                $this->logout();
            }
        }
    }
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $auth = new AdminAuth();
    
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    $errors = [];
    
    if (empty($username)) {
        $errors['username'] = 'Username is required';
    }
    
    if (empty($password)) {
        $errors['password'] = 'Password is required';
    }
    
    if (empty($errors)) {
        if ($auth->login($username, $password)) {
            header('Location: dashboard.php');
            exit();
        } else {
            $errors['login'] = 'Invalid username or password';
        }
    }
    
    $_SESSION['login_errors'] = $errors;
    $_SESSION['login_data'] = ['username' => $username];
    header('Location: login.php');
    exit();
}

// Handle logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $auth = new AdminAuth();
    $auth->logout();
}
?>
