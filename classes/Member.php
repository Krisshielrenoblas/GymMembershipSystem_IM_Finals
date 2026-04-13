<?php
/**
 * Member Management Class
 * Handles CRUD operations for gym members with SQL injection protection
 */

require_once __DIR__ . '/../config/database.php';

class Member {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    /**
     * Create a new member
     */
    public function create($data) {
        try {
            $sql = "INSERT INTO members (first_name, last_name, email, phone, date_of_birth, address, 
                    membership_type, membership_start_date, membership_end_date, status) 
                    VALUES (:first_name, :last_name, :email, :phone, :date_of_birth, :address, 
                    :membership_type, :membership_start_date, :membership_end_date, :status)";
            
            $stmt = $this->db->prepare($sql);
            
            // Bind parameters to prevent SQL injection
            $stmt->bindParam(':first_name', $data['first_name'], PDO::PARAM_STR);
            $stmt->bindParam(':last_name', $data['last_name'], PDO::PARAM_STR);
            $stmt->bindParam(':email', $data['email'], PDO::PARAM_STR);
            $stmt->bindParam(':phone', $data['phone'], PDO::PARAM_STR);
            $stmt->bindParam(':date_of_birth', $data['date_of_birth'], PDO::PARAM_STR);
            $stmt->bindParam(':address', $data['address'], PDO::PARAM_STR);
            $stmt->bindParam(':membership_type', $data['membership_type'], PDO::PARAM_STR);
            $stmt->bindParam(':membership_start_date', $data['membership_start_date'], PDO::PARAM_STR);
            $stmt->bindParam(':membership_end_date', $data['membership_end_date'], PDO::PARAM_STR);
            $stmt->bindParam(':status', $data['status'], PDO::PARAM_STR);
            
            return $stmt->execute();
            
        } catch(PDOException $exception) {
            error_log("Create member error: " . $exception->getMessage());
            return false;
        }
    }
    
    /**
     * Read all members with optional filtering
     */
    public function readAll($search = '', $status = '', $membership_type = '', $limit = 50, $offset = 0) {
        try {
            $sql = "SELECT * FROM members WHERE 1=1";
            $params = [];
            
            if (!empty($search)) {
                $sql .= " AND (first_name LIKE :search OR last_name LIKE :search OR email LIKE :search)";
                $params[':search'] = '%' . $search . '%';
            }
            
            if (!empty($status)) {
                $sql .= " AND status = :status";
                $params[':status'] = $status;
            }
            
            if (!empty($membership_type)) {
                $sql .= " AND membership_type = :membership_type";
                $params[':membership_type'] = $membership_type;
            }
            
            $sql .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
            
            $stmt = $this->db->prepare($sql);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value, PDO::PARAM_STR);
            }
            
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch(PDOException $exception) {
            error_log("Read members error: " . $exception->getMessage());
            return [];
        }
    }
    
    /**
     * Read single member by ID
     */
    public function readOne($id) {
        try {
            $sql = "SELECT * FROM members WHERE id = :id LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch(PDOException $exception) {
            error_log("Read member error: " . $exception->getMessage());
            return false;
        }
    }
    
    /**
     * Update member information
     */
    public function update($id, $data) {
        try {
            $sql = "UPDATE members SET 
                    first_name = :first_name,
                    last_name = :last_name,
                    email = :email,
                    phone = :phone,
                    date_of_birth = :date_of_birth,
                    address = :address,
                    membership_type = :membership_type,
                    membership_start_date = :membership_start_date,
                    membership_end_date = :membership_end_date,
                    status = :status
                    WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            
            // Bind parameters
            $stmt->bindParam(':first_name', $data['first_name'], PDO::PARAM_STR);
            $stmt->bindParam(':last_name', $data['last_name'], PDO::PARAM_STR);
            $stmt->bindParam(':email', $data['email'], PDO::PARAM_STR);
            $stmt->bindParam(':phone', $data['phone'], PDO::PARAM_STR);
            $stmt->bindParam(':date_of_birth', $data['date_of_birth'], PDO::PARAM_STR);
            $stmt->bindParam(':address', $data['address'], PDO::PARAM_STR);
            $stmt->bindParam(':membership_type', $data['membership_type'], PDO::PARAM_STR);
            $stmt->bindParam(':membership_start_date', $data['membership_start_date'], PDO::PARAM_STR);
            $stmt->bindParam(':membership_end_date', $data['membership_end_date'], PDO::PARAM_STR);
            $stmt->bindParam(':status', $data['status'], PDO::PARAM_STR);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            
            return $stmt->execute();
            
        } catch(PDOException $exception) {
            error_log("Update member error: " . $exception->getMessage());
            return false;
        }
    }
    
    /**
     * Delete member
     */
    public function delete($id) {
        try {
            // First check if payments table exists
            $table_check = $this->db->query("SHOW TABLES LIKE 'payments'");
            $payments_table_exists = $table_check->rowCount() > 0;
            
            if ($payments_table_exists) {
                // Check if member has payments
                $sql = "SELECT COUNT(*) as payment_count FROM payments WHERE member_id = :id";
                $stmt = $this->db->prepare($sql);
                $stmt->bindParam(':id', $id, PDO::PARAM_INT);
                $stmt->execute();
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($result['payment_count'] > 0) {
                    return ['success' => false, 'message' => 'Cannot delete member with payment records'];
                }
            }
            
            // Delete member
            $sql = "DELETE FROM members WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            
            $success = $stmt->execute();
            
            if ($success) {
                return ['success' => true, 'message' => 'Member deleted successfully'];
            } else {
                return ['success' => false, 'message' => 'Failed to delete member'];
            }
            
        } catch(PDOException $exception) {
            error_log("Delete member error: " . $exception->getMessage());
            return ['success' => false, 'message' => 'Database error occurred: ' . $exception->getMessage()];
        }
    }
    
    /**
     * Get member count
     */
    public function getCount($search = '', $status = '', $membership_type = '') {
        try {
            $sql = "SELECT COUNT(*) as total FROM members WHERE 1=1";
            $params = [];
            
            if (!empty($search)) {
                $sql .= " AND (first_name LIKE :search OR last_name LIKE :search OR email LIKE :search)";
                $params[':search'] = '%' . $search . '%';
            }
            
            if (!empty($status)) {
                $sql .= " AND status = :status";
                $params[':status'] = $status;
            }
            
            if (!empty($membership_type)) {
                $sql .= " AND membership_type = :membership_type";
                $params[':membership_type'] = $membership_type;
            }
            
            $stmt = $this->db->prepare($sql);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value, PDO::PARAM_STR);
            }
            
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total'];
            
        } catch(PDOException $exception) {
            error_log("Count members error: " . $exception->getMessage());
            return 0;
        }
    }
    
    /**
     * Check if email exists
     */
    public function emailExists($email, $exclude_id = null) {
        try {
            $sql = "SELECT id FROM members WHERE email = :email";
            $params = [':email' => $email];
            
            if ($exclude_id) {
                $sql .= " AND id != :exclude_id";
                $params[':exclude_id'] = $exclude_id;
            }
            
            $stmt = $this->db->prepare($sql);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->execute();
            return $stmt->rowCount() > 0;
            
        } catch(PDOException $exception) {
            error_log("Email check error: " . $exception->getMessage());
            return false;
        }
    }
    
    /**
     * Get membership statistics
     */
    public function getStatistics() {
        try {
            $sql = "SELECT 
                    COUNT(*) as total_members,
                    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_members,
                    SUM(CASE WHEN status = 'expired' THEN 1 ELSE 0 END) as expired_members,
                    SUM(CASE WHEN status = 'suspended' THEN 1 ELSE 0 END) as suspended_members,
                    SUM(CASE WHEN membership_type = 'basic' THEN 1 ELSE 0 END) as basic_members,
                    SUM(CASE WHEN membership_type = 'premium' THEN 1 ELSE 0 END) as premium_members,
                    SUM(CASE WHEN membership_type = 'vip' THEN 1 ELSE 0 END) as vip_members
                    FROM members";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch(PDOException $exception) {
            error_log("Statistics error: " . $exception->getMessage());
            return [];
        }
    }
}
?>
