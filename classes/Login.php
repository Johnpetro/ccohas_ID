<?php
require_once __DIR__ . '/../config.php';

class Login extends DBConnection {
    private $settings;
    private $campus_manager;
    
    public function __construct(){
        global $_settings;
        $this->settings = $_settings;
        $this->campus_manager = new CampusManager();
        parent::__construct();
        ini_set('display_error', 1);
    }
    
    public function __destruct(){
        parent::__destruct();
    }
    
    public function index(){
        echo "<h1>Access Denied</h1> <a href='".BASE_URL."'>Go Back.</a>";
    }
    
    public function login(){
        extract($_POST);
        
        // Validate input
        if(empty($username) || empty($password)){
            return json_encode(array('status' => 'error', 'message' => 'Username and password are required'));
        }
        
        // Escape inputs for security
        $username = $this->escape($username);
        $password = $this->escape($password);
        
        // Query user with campus information
        $query = "SELECT u.*, c.name as campus_name, c.code as campus_code, c.api_url 
                  FROM users u 
                  LEFT JOIN campuses c ON u.campus_id = c.id 
                  WHERE u.username = ? AND u.password = MD5(?) AND u.status = 'active'";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ss", $username, $password);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result->num_rows > 0){
            $user = $result->fetch_assoc();
            
            // Set session data
            foreach($user as $k => $v){
                if(!is_numeric($k) && $k != 'password'){
                    $this->settings->set_userdata($k, $v);
                }
            }
            
            // Ensure user_id is set for login check
            $this->settings->set_userdata('user_id', $user['id']);
            
            // Set login type based on role
            $this->settings->set_userdata('login_type', 1);
            
            // Update last login
            $update_query = "UPDATE users SET last_login = NOW() WHERE id = ?";
            $update_stmt = $this->conn->prepare($update_query);
            $update_stmt->bind_param("i", $user['id']);
            $update_stmt->execute();
            
            // Log activity
            $this->logActivity($user['id'], 'login', 'User logged in successfully');
            
            // Set campus context
            if($user['campus_id']){
                $this->campus_manager->setCurrentCampus($user['campus_id']);
            }
            
            return json_encode(array('status' => 'success', 'message' => 'Login successful'));
        } else {
            return json_encode(array('status' => 'incorrect', 'message' => 'Invalid username or password'));
        }
    }
    
    public function logout(){
        if(isset($_SESSION['user_id'])){
            $this->logActivity($_SESSION['user_id'], 'logout', 'User logged out');
        }
        
        if($this->settings->sess_des()){
            redirect('admin/login.php');
        }
    }
    
    public function register(){
        extract($_POST);
        
        // Validate input
        if(empty($name) || empty($email) || empty($username) || empty($password) || empty($campus_id)){
            return json_encode(array('status' => 'error', 'message' => 'All fields are required'));
        }
        
        // Check if username or email already exists
        $check_query = "SELECT id FROM users WHERE username = ? OR email = ?";
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bind_param("ss", $username, $email);
        $check_stmt->execute();
        
        if($check_stmt->get_result()->num_rows > 0){
            return json_encode(array('status' => 'error', 'message' => 'Username or email already exists'));
        }
        
        // Insert new user
        $insert_query = "INSERT INTO users (name, email, username, password, role, campus_id) 
                         VALUES (?, ?, ?, MD5(?), ?, ?)";
        $insert_stmt = $this->conn->prepare($insert_query);
        $insert_stmt->bind_param("sssssi", $name, $email, $username, $password, $role, $campus_id);
        
        if($insert_stmt->execute()){
            $user_id = $this->getLastInsertId();
            
            // Create student or staff record based on role
            if($role === 'student'){
                $this->createStudentRecord($user_id, $campus_id, $_POST);
            } elseif($role === 'staff'){
                $this->createStaffRecord($user_id, $campus_id, $_POST);
            }
            
            $this->logActivity($user_id, 'register', 'New user registered');
            return json_encode(array('status' => 'success', 'message' => 'Registration successful'));
        } else {
            return json_encode(array('status' => 'error', 'message' => 'Registration failed'));
        }
    }
    
    private function createStudentRecord($user_id, $campus_id, $data){
        $query = "INSERT INTO students (user_id, campus_id, student_id, program, year_of_study, semester) 
                  VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("iissss", 
            $user_id, 
            $campus_id, 
            $data['student_id'], 
            $data['program'], 
            $data['year_of_study'], 
            $data['semester']
        );
        $stmt->execute();
    }
    
    private function createStaffRecord($user_id, $campus_id, $data){
        $query = "INSERT INTO staff (user_id, campus_id, employee_id, department, position, hire_date) 
                  VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("iissss", 
            $user_id, 
            $campus_id, 
            $data['employee_id'], 
            $data['department'], 
            $data['position'], 
            $data['hire_date']
        );
        $stmt->execute();
    }
    
    private function logActivity($user_id, $action, $description){
        $query = "INSERT INTO activity_logs (user_id, campus_id, action, description, ip_address, user_agent) 
                  VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        $campus_id = $_SESSION['campus_id'] ?? null;
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $stmt->bind_param("iissss", $user_id, $campus_id, $action, $description, $ip_address, $user_agent);
        $stmt->execute();
    }
    
    public function getUserByCampus($campus_id){
        $query = "SELECT u.*, c.name as campus_name 
                  FROM users u 
                  LEFT JOIN campuses c ON u.campus_id = c.id 
                  WHERE u.campus_id = ? AND u.status = 'active'";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $campus_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $users = [];
        while($row = $result->fetch_assoc()){
            $users[] = $row;
        }
        return $users;
    }
    
    public function getAllUsers(){
        $query = "SELECT u.*, c.name as campus_name 
                  FROM users u 
                  LEFT JOIN campuses c ON u.campus_id = c.id 
                  WHERE u.status = 'active' 
                  ORDER BY u.name";
        $result = $this->query($query);
        
        $users = [];
        while($row = $result->fetch_assoc()){
            $users[] = $row;
        }
        return $users;
    }
}

// Only execute if this file is accessed directly (not included)
if (basename($_SERVER['PHP_SELF']) === 'Login.php') {
    $action = !isset($_GET['f']) ? 'none' : strtolower($_GET['f']);
    $auth = new Login();
    switch ($action) {
        case 'login':
            echo $auth->login();
            break;
        case 'register':
            echo $auth->register();
            break;
        case 'logout':
            echo $auth->logout();
            break;
        default:
            echo $auth->index();
            break;
    }
}
?>
