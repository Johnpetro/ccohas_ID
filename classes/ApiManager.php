<?php
require_once __DIR__ . '/../config.php';

class ApiManager extends DBConnection {
    private $campus_manager;
    
    public function __construct(){
        parent::__construct();
        $this->campus_manager = new CampusManager();
    }
    
    public function __destruct(){
        parent::__destruct();
    }
    
    /**
     * Get API URL for current campus
     */
    public function getCurrentCampusApiUrl(){
        $current_campus = $this->campus_manager->getCurrentCampus();
        return $this->getCampusApiUrl($current_campus);
    }
    
    /**
     * Get API URL for specific campus
     */
    public function getCampusApiUrl($campus_id){
        $campus = $this->campus_manager->getCampusById($campus_id);
        return $campus ? $campus['api_url'] : null;
    }
    
    /**
     * Generate ID card using campus-specific API
     */
    public function generateIdCard($user_id, $campus_id = null){
        if(!$campus_id){
            $campus_id = $this->campus_manager->getCurrentCampus();
        }
        
        $campus = $this->campus_manager->getCampusById($campus_id);
        if(!$campus){
            return ['status' => 'error', 'message' => 'Campus not found'];
        }
        
        // Get user data
        $user_data = $this->getUserData($user_id, $campus_id);
        if(!$user_data){
            return ['status' => 'error', 'message' => 'User not found'];
        }
        
        // Prepare API request data
        $api_data = [
            'ns' => $user_data['student_id'] ?? $user_data['employee_id'] ?? $user_data['id'],
            'college' => $campus['college_code'],
            'api_key' => $campus['api_key'],
            'api_secret' => $campus['api_secret']
        ];
        
        // Get student list from API
        $student_list_url = $campus['api_url'] . 'qralljson.php';
        $student_response = $this->makeApiCall($student_list_url, null, 'GET');
        
        if($student_response['status'] === 'success'){
            // Find the specific student in the response
            $student_data = $this->findStudentInResponse($student_response['data'], $api_data['ns']);
            if($student_data){
                return ['status' => 'success', 'student_data' => $student_data];
            } else {
                return ['status' => 'error', 'message' => 'Student not found in API response'];
            }
        }
        
        return $student_response;
    }
    
    /**
     * Get QR code image from campus API
     */
    public function getQrCodeImage($ns, $campus_id = null){
        if(!$campus_id){
            $campus_id = $this->campus_manager->getCurrentCampus();
        }
        
        $campus = $this->campus_manager->getCampusById($campus_id);
        if(!$campus){
            return ['status' => 'error', 'message' => 'Campus not found'];
        }
        
        $api_data = [
            'ns' => $ns,
            'college' => $campus['college_code'],
            'api_key' => $campus['api_key'],
            'api_secret' => $campus['api_secret']
        ];
        
        $qr_image_url = $campus['api_url'] . 'qrcodeimg.php';
        return $this->makeApiCall($qr_image_url, $api_data, 'POST');
    }
    
    /**
     * Get QR code info from campus API
     */
    public function getQrCodeInfo($ns, $campus_id = null){
        if(!$campus_id){
            $campus_id = $this->campus_manager->getCurrentCampus();
        }
        
        $campus = $this->campus_manager->getCampusById($campus_id);
        if(!$campus){
            return ['status' => 'error', 'message' => 'Campus not found'];
        }
        
        $api_data = [
            'ns' => $ns,
            'college' => $campus['college_code'],
            'api_key' => $campus['api_key'],
            'api_secret' => $campus['api_secret']
        ];
        
        $qr_info_url = $campus['api_url'] . 'qrcodeinfo.php';
        return $this->makeApiCall($qr_info_url, $api_data, 'POST');
    }
    
    /**
     * Get user data for API
     */
    private function getUserData($user_id, $campus_id){
        $query = "SELECT u.*, c.name as campus_name, c.code as campus_code,
                         s.student_id, s.program, s.year_of_study, s.semester,
                         st.employee_id, st.department, st.position
                  FROM users u
                  LEFT JOIN campuses c ON u.campus_id = c.id
                  LEFT JOIN students s ON u.id = s.user_id AND s.campus_id = ?
                  LEFT JOIN staff st ON u.id = st.user_id AND st.campus_id = ?
                  WHERE u.id = ? AND u.campus_id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("iiii", $campus_id, $campus_id, $user_id, $campus_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
    }
    
    /**
     * Prepare data for API call
     */
    private function prepareApiData($user_data, $campus_id){
        $campus = $this->campus_manager->getCampusById($campus_id);
        
        $api_data = [
            'user_id' => $user_data['id'],
            'name' => $user_data['name'],
            'email' => $user_data['email'],
            'role' => $user_data['role'],
            'campus' => [
                'id' => $campus_id,
                'name' => $campus['name'],
                'code' => $campus['code']
            ],
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        // Add role-specific data
        if($user_data['role'] === 'student'){
            $api_data['student_data'] = [
                'student_id' => $user_data['student_id'],
                'program' => $user_data['program'],
                'year_of_study' => $user_data['year_of_study'],
                'semester' => $user_data['semester']
            ];
        } elseif($user_data['role'] === 'staff'){
            $api_data['staff_data'] = [
                'employee_id' => $user_data['employee_id'],
                'department' => $user_data['department'],
                'position' => $user_data['position']
            ];
        }
        
        return $api_data;
    }
    
    /**
     * Make API call to campus-specific endpoint
     */
    private function makeApiCall($url, $data = null, $method = 'POST'){
        $ch = curl_init();
        
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        
        if($method === 'POST' && $data){
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Accept: application/json'
            ]);
        } elseif($method === 'GET'){
            curl_setopt($ch, CURLOPT_HTTPGET, true);
        }
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        
        curl_close($ch);
        
        if($error){
            return ['status' => 'error', 'message' => 'API call failed: ' . $error];
        }
        
        if($http_code !== 200){
            return ['status' => 'error', 'message' => 'API returned HTTP ' . $http_code];
        }
        
        // For GET requests that return raw JSON, try to decode
        if($method === 'GET'){
            $decoded_response = json_decode($response, true);
            if($decoded_response !== null){
                return ['status' => 'success', 'data' => $decoded_response];
            } else {
                // Handle the case where response needs to be wrapped in array
                $wrapped_response = "[". $response ."]";
                $wrapped_response = str_replace("}","},", $wrapped_response);
                $wrapped_response = str_replace("},]","}]", $wrapped_response);
                $decoded_response = json_decode($wrapped_response, true);
                
                if($decoded_response !== null){
                    return ['status' => 'success', 'data' => $decoded_response];
                }
            }
        }
        
        $decoded_response = json_decode($response, true);
        if($decoded_response !== null){
            return $decoded_response;
        }
        
        return ['status' => 'success', 'data' => $response];
    }
    
    /**
     * Find student in API response
     */
    private function findStudentInResponse($response_data, $ns){
        if(is_array($response_data)){
            foreach($response_data as $student){
                if(isset($student['NS']) && $student['NS'] == $ns){
                    return $student;
                }
            }
        }
        return null;
    }
    
    /**
     * Update QR code in database
     */
    private function updateQrCode($user_id, $campus_id, $qr_code){
        $user_data = $this->getUserData($user_id, $campus_id);
        
        if($user_data['role'] === 'student'){
            $query = "UPDATE students SET qr_code = ? WHERE user_id = ? AND campus_id = ?";
        } elseif($user_data['role'] === 'staff'){
            $query = "UPDATE staff SET qr_code = ? WHERE user_id = ? AND campus_id = ?";
        } else {
            return false;
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("sii", $qr_code, $user_id, $campus_id);
        return $stmt->execute();
    }
    
    /**
     * Sync user data with campus API
     */
    public function syncUserData($user_id, $campus_id = null){
        if(!$campus_id){
            $campus_id = $this->campus_manager->getCurrentCampus();
        }
        
        $api_url = $this->getCampusApiUrl($campus_id);
        if(!$api_url){
            return ['status' => 'error', 'message' => 'API URL not configured for this campus'];
        }
        
        $user_data = $this->getUserData($user_id, $campus_id);
        if(!$user_data){
            return ['status' => 'error', 'message' => 'User not found'];
        }
        
        $api_data = $this->prepareApiData($user_data, $campus_id);
        $response = $this->makeApiCall($api_url . 'sync-user', $api_data);
        
        return $response;
    }
    
    /**
     * Get students from campus API
     */
    public function getStudentsFromApi($campus_id = null){
        if(!$campus_id){
            $campus_id = $this->campus_manager->getCurrentCampus();
        }
        
        $campus = $this->campus_manager->getCampusById($campus_id);
        if(!$campus){
            return ['status' => 'error', 'message' => 'Campus not found'];
        }
        
        $student_list_url = $campus['api_url'] . 'qralljson.php';
        return $this->makeApiCall($student_list_url, null, 'GET');
    }
    
    /**
     * Test API connection for campus
     */
    public function testApiConnection($campus_id){
        $api_url = $this->getCampusApiUrl($campus_id);
        if(!$api_url){
            return ['status' => 'error', 'message' => 'API URL not configured'];
        }
        
        $test_data = [
            'test' => true,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        $response = $this->makeApiCall($api_url . 'test', $test_data);
        return $response;
    }
    
    /**
     * Get API status for all campuses
     */
    public function getAllCampusApiStatus(){
        $campuses = $this->campus_manager->getAllCampuses();
        $status = [];
        
        foreach($campuses as $campus){
            $test_result = $this->testApiConnection($campus['id']);
            $status[] = [
                'campus_id' => $campus['id'],
                'campus_name' => $campus['name'],
                'api_url' => $campus['api_url'],
                'status' => $test_result['status'],
                'message' => $test_result['message'] ?? 'OK'
            ];
        }
        
        return $status;
    }
}

// Only execute if this file is accessed directly (not included)
if (basename($_SERVER['PHP_SELF']) === 'ApiManager.php') {
    $action = !isset($_GET['f']) ? 'none' : strtolower($_GET['f']);
    $api_manager = new ApiManager();

    switch ($action) {
    case 'generate_id_card':
        $user_id = $_POST['user_id'] ?? null;
        $campus_id = $_POST['campus_id'] ?? null;
        echo json_encode($api_manager->generateIdCard($user_id, $campus_id));
        break;
        
    case 'get_qr_image':
        $ns = $_POST['ns'] ?? $_GET['ns'] ?? null;
        $campus_id = $_POST['campus_id'] ?? $_GET['campus_id'] ?? null;
        echo json_encode($api_manager->getQrCodeImage($ns, $campus_id));
        break;
        
    case 'get_qr_info':
        $ns = $_POST['ns'] ?? $_GET['ns'] ?? null;
        $campus_id = $_POST['campus_id'] ?? $_GET['campus_id'] ?? null;
        echo json_encode($api_manager->getQrCodeInfo($ns, $campus_id));
        break;
        
    case 'get_students':
        $campus_id = $_GET['campus_id'] ?? null;
        echo json_encode($api_manager->getStudentsFromApi($campus_id));
        break;
        
    case 'sync_user':
        $user_id = $_POST['user_id'] ?? null;
        $campus_id = $_POST['campus_id'] ?? null;
        echo json_encode($api_manager->syncUserData($user_id, $campus_id));
        break;
        
    case 'test_api':
        $campus_id = $_GET['campus_id'] ?? null;
        echo json_encode($api_manager->testApiConnection($campus_id));
        break;
        
    case 'api_status':
        echo json_encode($api_manager->getAllCampusApiStatus());
        break;
        
    default:
        echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
        break;
    }
}
?>
