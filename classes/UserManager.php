<?php
require_once __DIR__ . '/../config.php';

class UserManager extends DBConnection {
    private $settings;
    
    public function __construct(){
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }
    
    public function __destruct(){
        parent::__destruct();
    }
    
    /**
     * Add new user
     */
    public function addUser(){
        extract($_POST);
        
        // Validate input
        if(empty($name) || empty($email) || empty($username) || empty($password) || empty($role) || empty($campus_id)){
            return json_encode(array('status' => 'error', 'message' => 'All fields are required'));
        }
        
        // Check if username or email already exists
        $check_query = "SELECT id FROM users WHERE username = ? OR email = ?";
        $stmt = $this->conn->prepare($check_query);
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result->num_rows > 0){
            return json_encode(array('status' => 'error', 'message' => 'Username or email already exists'));
        }
        
        // Validate role
        $valid_roles = ['super_admin', 'campus_admin', 'staff', 'student'];
        if(!in_array($role, $valid_roles)){
            return json_encode(array('status' => 'error', 'message' => 'Invalid role'));
        }
        
        // Validate campus
        $campus_query = "SELECT id FROM campuses WHERE id = ? AND status = 'active'";
        $stmt = $this->conn->prepare($campus_query);
        $stmt->bind_param("i", $campus_id);
        $stmt->execute();
        $campus_result = $stmt->get_result();
        
        if($campus_result->num_rows === 0){
            return json_encode(array('status' => 'error', 'message' => 'Invalid campus'));
        }
        
        // Insert user
        $password_hash = md5($password);
        $insert_query = "INSERT INTO users (name, email, username, password, role, campus_id, status, created_at) 
                         VALUES (?, ?, ?, ?, ?, ?, 'active', NOW())";
        $stmt = $this->conn->prepare($insert_query);
        $stmt->bind_param("sssssi", $name, $email, $username, $password_hash, $role, $campus_id);
        
        if($stmt->execute()){
            $user_id = $this->getLastInsertId();
            
            // Log activity
            $this->logActivity($user_id, 'user_created', 'New user created: ' . $name);
            
            return json_encode(array('status' => 'success', 'message' => 'User created successfully'));
        } else {
            return json_encode(array('status' => 'error', 'message' => 'Failed to create user'));
        }
    }
    
    /**
     * Reset user password
     */
    public function resetPassword(){
        $user_id = $_POST['user_id'] ?? null;
        
        if(!$user_id){
            return json_encode(array('status' => 'error', 'message' => 'User ID is required'));
        }
        
        // Check if user exists
        $check_query = "SELECT id, name FROM users WHERE id = ?";
        $stmt = $this->conn->prepare($check_query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result->num_rows === 0){
            return json_encode(array('status' => 'error', 'message' => 'User not found'));
        }
        
        $user = $result->fetch_assoc();
        
        // Reset password to default
        $default_password = md5('admin123');
        $update_query = "UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($update_query);
        $stmt->bind_param("si", $default_password, $user_id);
        
        if($stmt->execute()){
            // Log activity
            $this->logActivity($user_id, 'password_reset', 'Password reset for user: ' . $user['name']);
            
            return json_encode(array('status' => 'success', 'message' => 'Password reset successfully to admin123'));
        } else {
            return json_encode(array('status' => 'error', 'message' => 'Failed to reset password'));
        }
    }
    
    /**
     * Toggle user status (activate/deactivate)
     */
    public function toggleStatus(){
        $user_id = $_POST['user_id'] ?? null;
        $status = $_POST['status'] ?? null;
        
        if(!$user_id || !$status){
            return json_encode(array('status' => 'error', 'message' => 'User ID and status are required'));
        }
        
        // Validate status
        if(!in_array($status, ['active', 'inactive'])){
            return json_encode(array('status' => 'error', 'message' => 'Invalid status'));
        }
        
        // Check if user exists
        $check_query = "SELECT id, name FROM users WHERE id = ?";
        $stmt = $this->conn->prepare($check_query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result->num_rows === 0){
            return json_encode(array('status' => 'error', 'message' => 'User not found'));
        }
        
        $user = $result->fetch_assoc();
        
        // Update status
        $update_query = "UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($update_query);
        $stmt->bind_param("si", $status, $user_id);
        
        if($stmt->execute()){
            // Log activity
            $action = $status === 'active' ? 'activated' : 'deactivated';
            $this->logActivity($user_id, 'user_status_changed', 'User ' . $action . ': ' . $user['name']);
            
            return json_encode(array('status' => 'success', 'message' => 'User ' . $action . ' successfully'));
        } else {
            return json_encode(array('status' => 'error', 'message' => 'Failed to update user status'));
        }
    }
    
    /**
     * Delete user
     */
    public function deleteUser(){
        $user_id = $_POST['user_id'] ?? null;
        
        if(!$user_id){
            return json_encode(array('status' => 'error', 'message' => 'User ID is required'));
        }
        
        // Check if user exists
        $check_query = "SELECT id, name, role FROM users WHERE id = ?";
        $stmt = $this->conn->prepare($check_query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result->num_rows === 0){
            return json_encode(array('status' => 'error', 'message' => 'User not found'));
        }
        
        $user = $result->fetch_assoc();
        
        // Prevent deletion of super admin
        if($user['role'] === 'super_admin'){
            return json_encode(array('status' => 'error', 'message' => 'Cannot delete super administrator'));
        }
        
        // Delete user
        $delete_query = "DELETE FROM users WHERE id = ?";
        $stmt = $this->conn->prepare($delete_query);
        $stmt->bind_param("i", $user_id);
        
        if($stmt->execute()){
            // Log activity
            $this->logActivity($user_id, 'user_deleted', 'User deleted: ' . $user['name']);
            
            return json_encode(array('status' => 'success', 'message' => 'User deleted successfully'));
        } else {
            return json_encode(array('status' => 'error', 'message' => 'Failed to delete user'));
        }
    }
    
    /**
     * Get user by ID
     */
    public function getUserById($user_id){
        $query = "SELECT u.*, c.name as campus_name FROM users u 
                  LEFT JOIN campuses c ON u.campus_id = c.id 
                  WHERE u.id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    
    /**
     * Get all users
     */
    public function getAllUsers($campus_id = null){
        if($campus_id){
            $query = "SELECT u.*, c.name as campus_name FROM users u 
                      LEFT JOIN campuses c ON u.campus_id = c.id 
                      WHERE u.campus_id = ? ORDER BY u.name";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("i", $campus_id);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $query = "SELECT u.*, c.name as campus_name FROM users u 
                      LEFT JOIN campuses c ON u.campus_id = c.id 
                      ORDER BY u.name";
            $result = $this->conn->query($query);
        }
        
        $users = [];
        while($row = $result->fetch_assoc()){
            $users[] = $row;
        }
        return $users;
    }
    
    /**
     * Log activity
     */
    private function logActivity($user_id, $action, $description){
        // You can implement activity logging here if needed
        // For now, we'll just return true
        return true;
    }
}

// Only execute if this file is accessed directly (not included)
if (basename($_SERVER['PHP_SELF']) === 'UserManager.php') {
    $action = !isset($_GET['f']) ? 'none' : strtolower($_GET['f']);
    $user_manager = new UserManager();

    switch ($action) {
        case 'adduser':
            echo $user_manager->addUser();
            break;
        case 'resetpassword':
            echo $user_manager->resetPassword();
            break;
        case 'togglestatus':
            echo $user_manager->toggleStatus();
            break;
        case 'deleteuser':
            echo $user_manager->deleteUser();
            break;
        default:
            echo json_encode(array('status' => 'error', 'message' => 'Invalid action'));
            break;
    }
}
?>
