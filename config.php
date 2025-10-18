<?php
ob_start();
ini_set('date.timezone','Africa/Dar_es_Salaam');
date_default_timezone_set('Africa/Dar_es_Salaam');
session_start();

require_once('initialize.php');
require_once('classes/DBConnection.php');
require_once('classes/CampusManager.php');
require_once('classes/SystemSettings.php');
require_once('classes/Login.php');
require_once('classes/UserManager.php');
require_once('classes/ApiManager.php');
require_once('classes/CampusEndpoint.php');

$db = new DBConnection;
$conn = $db->conn;
$campus_manager = new CampusManager();
$_settings = new SystemSettings();

function redirect($url=''){
    if(!empty($url))
    echo '<script>location.href="'.BASE_URL.$url.'"</script>';
}

function validate_image($file){
    if(!empty($file)){
        if(is_file(BASE_APP.$file)){
            return BASE_URL.$file;
        }else{
            return BASE_URL.'dist/img/no-image-available.png';
        }
    }else{
        return BASE_URL.'dist/img/no-image-available.png';
    }
}

function isMobileDevice(){
    $aMobileUA = array(
        '/iphone/i' => 'iPhone', 
        '/ipod/i' => 'iPod', 
        '/ipad/i' => 'iPad', 
        '/android/i' => 'Android', 
        '/blackberry/i' => 'BlackBerry', 
        '/webos/i' => 'Mobile'
    );

    foreach($aMobileUA as $sMobileKey => $sMobileOS){
        if(preg_match($sMobileKey, $_SERVER['HTTP_USER_AGENT'])){
            return true;
        }
    }
    return false;
}

function getCurrentCampus(){
    global $campus_manager;
    return $campus_manager->getCurrentCampus();
}

function hasPermission($permission, $campus = null){
    global $campus_manager;
    return $campus_manager->hasPermission($permission, $campus);
}

ob_end_flush();
?>
