<?php
// Unified Campus System Configuration
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'unified_campus_system');

// System Configuration
define('BASE_URL', 'http://localhost/unified_system/');
define('BASE_APP', __DIR__ . '/');
define('SYSTEM_NAME', 'Unified Campus Identity Management System');
define('SYSTEM_VERSION', '1.0.0');

// User Roles
define('USER_ROLES', [
    'super_admin' => 'Super Administrator',
    'campus_admin' => 'Campus Administrator',
    'staff' => 'Staff Member',
    'student' => 'Student'
]);

// Session Configuration
// Only set session ini settings if session is not already active
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0); // Set to 1 for HTTPS
}
?>
