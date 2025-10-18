<?php
require_once __DIR__ . '/../config.php';

class SystemSettings extends DBConnection {
    private $settings = [];
    
    public function __construct(){
        parent::__construct();
        $this->loadSettings();
    }
    
    public function __destruct(){
        parent::__destruct();
    }
    
    /**
     * Load system settings from database
     */
    private function loadSettings(){
        $query = "SELECT setting_key, setting_value FROM system_settings";
        $result = $this->query($query);
        
        while($row = $result->fetch_assoc()){
            $this->settings[$row['setting_key']] = $row['setting_value'];
        }
    }
    
    /**
     * Get setting value
     */
    public function get($key, $default = null){
        return isset($this->settings[$key]) ? $this->settings[$key] : $default;
    }
    
    /**
     * Set setting value
     */
    public function set($key, $value, $description = null){
        $query = "INSERT INTO system_settings (setting_key, setting_value, description) 
                  VALUES (?, ?, ?) 
                  ON DUPLICATE KEY UPDATE setting_value = ?, description = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("sssss", $key, $value, $description, $value, $description);
        
        if($stmt->execute()){
            $this->settings[$key] = $value;
            return true;
        }
        return false;
    }
    
    /**
     * Set user data in session
     */
    public function set_userdata($key, $value){
        $_SESSION[$key] = $value;
    }
    
    /**
     * Get user data from session
     */
    public function userdata($key){
        return isset($_SESSION[$key]) ? $_SESSION[$key] : null;
    }
    
    /**
     * Destroy session
     */
    public function sess_des(){
        session_destroy();
        return true;
    }
    
    /**
     * Check if user is logged in
     */
    public function is_logged_in(){
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
    
    /**
     * Get current user info
     */
    public function getCurrentUser(){
        if(!$this->is_logged_in()){
            return null;
        }
        
        return [
            'id' => $_SESSION['user_id'],
            'name' => $_SESSION['name'],
            'email' => $_SESSION['email'],
            'username' => $_SESSION['username'],
            'role' => $_SESSION['role'],
            'campus_id' => $_SESSION['campus_id'],
            'campus_name' => $_SESSION['campus_name'] ?? null
        ];
    }
    
    /**
     * Check if user has specific role
     */
    public function hasRole($role){
        $user = $this->getCurrentUser();
        return $user && $user['role'] === $role;
    }
    
    /**
     * Check if user is super admin
     */
    public function isSuperAdmin(){
        return $this->hasRole('super_admin');
    }
    
    /**
     * Check if user is campus admin
     */
    public function isCampusAdmin(){
        return $this->hasRole('campus_admin');
    }
    
    /**
     * Get all settings
     */
    public function getAllSettings(){
        return $this->settings;
    }
    
    /**
     * Update multiple settings
     */
    public function updateSettings($settings){
        $success = true;
        foreach($settings as $key => $value){
            if(!$this->set($key, $value)){
                $success = false;
            }
        }
        return $success;
    }
    
    /**
     * Get system information
     */
    public function getSystemInfo(){
        return [
            'name' => $this->get('system_name', SYSTEM_NAME),
            'version' => $this->get('system_version', SYSTEM_VERSION),
            'timezone' => $this->get('default_timezone', 'Africa/Dar_es_Salaam'),
            'session_timeout' => $this->get('session_timeout', '3600'),
            'max_login_attempts' => $this->get('max_login_attempts', '5'),
            'id_card_template' => $this->get('id_card_template', 'default'),
            'qr_code_size' => $this->get('qr_code_size', '200')
        ];
    }
}
?>
