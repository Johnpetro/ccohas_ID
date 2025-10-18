<?php
require_once __DIR__ . '/../config.php';

class CampusManager extends DBConnection {
    private $settings;
    private $current_campus;
    
    public function __construct(){
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }
    
    public function __destruct(){
        parent::__destruct();
    }
    
    /**
     * Get current campus from session or detect from URL
     */
    public function getCurrentCampus(){
        if($this->current_campus) {
            return $this->current_campus;
        }
        
        // Check if user is logged in
        if(isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])){
            $user_role = $_SESSION['user_role'] ?? '';
            
            // For super admin, check session campus or default to first campus
            if($user_role === 'super_admin'){
                if(isset($_SESSION['campus_id']) && !empty($_SESSION['campus_id'])){
                    $this->current_campus = $_SESSION['campus_id'];
                    return $this->current_campus;
                }
                // Default to first campus for super admin
                $first_campus = $this->getAllCampuses()[0] ?? null;
                if($first_campus){
                    $this->current_campus = $first_campus['id'];
                    $_SESSION['campus_id'] = $first_campus['id'];
                    return $first_campus['id'];
                }
            } else {
                // Regular users use their assigned campus
                if(isset($_SESSION['campus_id']) && !empty($_SESSION['campus_id'])){
                    $this->current_campus = $_SESSION['campus_id'];
                    return $this->current_campus;
                }
            }
        }
        
        // Detect from URL (for non-logged in users or special cases)
        $path = $_SERVER['REQUEST_URI'];
        $campuses = $this->getAllCampuses();
        foreach($campuses as $campus){
            if(strpos($path, strtolower($campus['code'])) !== false){
                $this->current_campus = $campus['id'];
                $_SESSION['campus_id'] = $campus['id'];
                return $campus['id'];
            }
        }
        
        // Default to first campus if none detected
        $first_campus = $this->getAllCampuses()[0] ?? null;
        if($first_campus){
            $this->current_campus = $first_campus['id'];
            return $first_campus['id'];
        }
        
        return null;
    }
    
    /**
     * Set current campus
     */
    public function setCurrentCampus($campus_id){
        $campus = $this->getCampusById($campus_id);
        if($campus){
            $this->current_campus = $campus_id;
            $_SESSION['campus_id'] = $campus_id;
            return true;
        }
        return false;
    }
    
    /**
     * Get campus by ID
     */
    public function getCampusById($campus_id){
        $query = "SELECT * FROM campuses WHERE id = ? AND status = 'active'";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $campus_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    
    /**
     * Get campus by code
     */
    public function getCampusByCode($code){
        $query = "SELECT * FROM campuses WHERE code = ? AND status = 'active'";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $code);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    
    /**
     * Get campus configuration
     */
    public function getCampusConfig($campus_id = null){
        if(!$campus_id){
            $campus_id = $this->getCurrentCampus();
        }
        
        return $this->getCampusById($campus_id);
    }
    
    /**
     * Get campus API URL
     */
    public function getCampusApiUrl($campus_id = null){
        $campus = $this->getCampusConfig($campus_id);
        return $campus ? $campus['api_url'] : null;
    }
    
    /**
     * Check if user has permission for specific campus
     */
    public function hasPermission($permission, $campus = null){
        if(!isset($_SESSION['user_id'])){
            return false;
        }
        
        $user_role = $_SESSION['role'] ?? 'student';
        $user_campus = $_SESSION['campus_id'] ?? null;
        
        // Super admin has all permissions
        if($user_role === 'super_admin'){
            return true;
        }
        
        // Campus admin has permissions for their campus only
        if($user_role === 'campus_admin'){
            if($campus && $campus != $user_campus){
                return false;
            }
            return true;
        }
        
        // Staff and students have limited permissions
        if($user_role === 'staff' || $user_role === 'student'){
            if($campus && $campus != $user_campus){
                return false;
            }
            return in_array($permission, ['view_profile', 'edit_profile']);
        }
        
        return false;
    }
    
    /**
     * Get all campuses
     */
    public function getAllCampuses(){
        $query = "SELECT * FROM campuses WHERE status = 'active' ORDER BY name";
        $result = $this->query($query);
        $campuses = [];
        while($row = $result->fetch_assoc()){
            $campuses[] = $row;
        }
        return $campuses;
    }
    
    /**
     * Get campus statistics
     */
    public function getCampusStats($campus_id){
        $stats = [];
        
        // Get user count for this campus
        $query = "SELECT COUNT(*) as count FROM users WHERE campus_id = ? AND status = 'active'";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $campus_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['users'] = $result->fetch_assoc()['count'];
        
        // Get student count
        $query = "SELECT COUNT(*) as count FROM users u 
                  JOIN students s ON u.id = s.user_id 
                  WHERE u.campus_id = ? AND u.status = 'active' AND s.status = 'active'";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $campus_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['students'] = $result->fetch_assoc()['count'];
        
        // Get staff count
        $query = "SELECT COUNT(*) as count FROM users u 
                  JOIN staff s ON u.id = s.user_id 
                  WHERE u.campus_id = ? AND u.status = 'active' AND s.status = 'active'";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $campus_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['staff'] = $result->fetch_assoc()['count'];
        
        return $stats;
    }
    
    /**
     * Switch campus context
     */
    public function switchCampus($campus_id){
        if($this->hasPermission('switch_campus', $campus_id)){
            return $this->setCurrentCampus($campus_id);
        }
        return false;
    }
    
    /**
     * Create new campus
     */
    public function createCampus($data){
        $query = "INSERT INTO campuses (name, code, api_url, logo, address, phone, email) 
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("sssssss", 
            $data['name'], 
            $data['code'], 
            $data['api_url'], 
            $data['logo'], 
            $data['address'], 
            $data['phone'], 
            $data['email']
        );
        
        if($stmt->execute()){
            return $this->getLastInsertId();
        }
        return false;
    }
    
    /**
     * Update campus
     */
    public function updateCampus($campus_id, $data){
        $query = "UPDATE campuses SET name=?, code=?, api_url=?, logo=?, address=?, phone=?, email=? 
                  WHERE id=?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("sssssssi", 
            $data['name'], 
            $data['code'], 
            $data['api_url'], 
            $data['logo'], 
            $data['address'], 
            $data['phone'], 
            $data['email'],
            $campus_id
        );
        
        return $stmt->execute();
    }
}
?>