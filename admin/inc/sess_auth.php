<?php
require_once(__DIR__ . '/../../config.php');

// Check if user is logged in
if(!$_settings->is_logged_in()){
    redirect('admin/login.php');
}

// Get current user info
$user = $_settings->getCurrentUser();

// Handle campus logic based on user role
if($user['role'] === 'super_admin') {
    // Super admin can access any campus - no restrictions
    $current_campus = null; // Super admin doesn't need a specific campus
} else {
    // Regular users are restricted to their assigned campus
    $current_campus = $user['campus_id'];
    if(empty($current_campus)){
        redirect('admin/login.php');
    }
}
?>
