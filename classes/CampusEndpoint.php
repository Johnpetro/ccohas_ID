<?php
require_once __DIR__ . '/../config.php';

// Only execute if this file is accessed directly (not included)
if (basename($_SERVER['PHP_SELF']) === 'CampusEndpoint.php') {
    $action = !isset($_GET['f']) ? 'none' : strtolower($_GET['f']);
    $campus_manager = new CampusManager();

    switch ($action) {
    case 'switchcampus':
        $campus_id = $_POST['campus_id'] ?? null;
        if($campus_id && $campus_manager->switchCampus($campus_id)){
            echo json_encode(['status' => 'success', 'message' => 'Campus switched successfully']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to switch campus']);
        }
        break;
        
    case 'getcampuses':
        $campuses = $campus_manager->getAllCampuses();
        echo json_encode(['status' => 'success', 'campuses' => $campuses]);
        break;
        
    case 'getcampusstats':
        $campus_id = $_GET['campus_id'] ?? null;
        if($campus_id){
            $stats = $campus_manager->getCampusStats($campus_id);
            echo json_encode(['status' => 'success', 'stats' => $stats]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Campus ID required']);
        }
        break;
        
    default:
        echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
        break;
    }
}
?>
