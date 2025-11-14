<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/security.php';
require_once 'includes/functions.php';

startSecureSession();

if (is_logged_in()) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    // Delete session from database
    $session_id = session_id();
    $stmt = $conn->prepare("DELETE FROM user_sessions WHERE session_id = :session_id");
    $stmt->execute(['session_id' => $session_id]);
    
    // Log logout
    log_security_event('USER_LOGOUT', [], $_SESSION['user_id']);
    
    // Destroy session
    $_SESSION = array();
    
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    session_destroy();
}

set_flash_message('You have been logged out successfully.', 'success');
redirect(SITE_URL . '/index.php');
?>
