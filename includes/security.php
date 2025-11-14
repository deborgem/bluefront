<?php
/**
 * Security Functions
 * Input validation, sanitization, and protection
 */

/**
 * Sanitize input data
 */
function sanitize_input($data) {
    if (is_array($data)) {
        return array_map('sanitize_input', $data);
    }
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Validate email format
 */
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate password strength
 */
function validate_password($password) {
    $errors = [];
    
    if (strlen($password) < PASSWORD_MIN_LENGTH) {
        $errors[] = "Password must be at least " . PASSWORD_MIN_LENGTH . " characters long";
    }
    
    if (PASSWORD_REQUIRE_UPPERCASE && !preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter";
    }
    
    if (PASSWORD_REQUIRE_LOWERCASE && !preg_match('/[a-z]/', $password)) {
        $errors[] = "Password must contain at least one lowercase letter";
    }
    
    if (PASSWORD_REQUIRE_NUMBER && !preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number";
    }
    
    if (PASSWORD_REQUIRE_SPECIAL && !preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = "Password must contain at least one special character";
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

/**
 * Hash password securely using bcrypt
 */
function hash_password($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

/**
 * Verify password
 */
function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Generate CSRF token
 */
function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verify_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || !isset($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get CSRF token HTML input
 */
function csrf_token_field() {
    $token = generate_csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

/**
 * Generate random token
 */
function generate_random_token($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * Get client IP address
 */
function get_client_ip() {
    $ip = '';
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

/**
 * Log security event
 */
function log_security_event($event_type, $details = [], $user_id = null) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("
        INSERT INTO audit_log (user_id, action, ip_address, user_agent, new_values) 
        VALUES (:user_id, :action, :ip, :user_agent, :details)
    ");
    
    $stmt->execute([
        'user_id' => $user_id,
        'action' => $event_type,
        'ip' => get_client_ip(),
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
        'details' => json_encode($details)
    ]);
}

/**
 * Check if account is locked
 */
function is_account_locked($user_id, $conn) {
    $stmt = $conn->prepare("
        SELECT account_locked_until, failed_login_attempts 
        FROM users 
        WHERE user_id = :user_id
    ");
    $stmt->execute(['user_id' => $user_id]);
    $user = $stmt->fetch();
    
    if ($user && $user['account_locked_until']) {
        $locked_until = strtotime($user['account_locked_until']);
        if (time() < $locked_until) {
            return true;
        } else {
            // Unlock account
            $stmt = $conn->prepare("
                UPDATE users 
                SET account_locked_until = NULL, failed_login_attempts = 0 
                WHERE user_id = :user_id
            ");
            $stmt->execute(['user_id' => $user_id]);
        }
    }
    return false;
}

/**
 * Record failed login attempt
 */
function record_failed_login($user_id, $conn) {
    $stmt = $conn->prepare("
        UPDATE users 
        SET failed_login_attempts = failed_login_attempts + 1 
        WHERE user_id = :user_id
    ");
    $stmt->execute(['user_id' => $user_id]);
    
    // Check if account should be locked
    $stmt = $conn->prepare("
        SELECT failed_login_attempts 
        FROM users 
        WHERE user_id = :user_id
    ");
    $stmt->execute(['user_id' => $user_id]);
    $user = $stmt->fetch();
    
    if ($user && $user['failed_login_attempts'] >= MAX_LOGIN_ATTEMPTS) {
        $lockout_until = date('Y-m-d H:i:s', time() + LOCKOUT_DURATION);
        $stmt = $conn->prepare("
            UPDATE users 
            SET account_locked_until = :lockout_until 
            WHERE user_id = :user_id
        ");
        $stmt->execute([
            'user_id' => $user_id,
            'lockout_until' => $lockout_until
        ]);
        
        log_security_event('ACCOUNT_LOCKED', ['user_id' => $user_id], $user_id);
        return true; // Account locked
    }
    return false; // Not locked yet
}

/**
 * Reset failed login attempts
 */
function reset_failed_logins($user_id, $conn) {
    $stmt = $conn->prepare("
        UPDATE users 
        SET failed_login_attempts = 0, account_locked_until = NULL 
        WHERE user_id = :user_id
    ");
    $stmt->execute(['user_id' => $user_id]);
}

/**
 * Check if user is logged in
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if user is admin
 */
function is_admin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

/**
 * Require login
 */
function require_login() {
    if (!is_logged_in()) {
        header('Location: ' . SITE_URL . '/login.php');
        exit();
    }
}

/**
 * Require admin
 */
function require_admin() {
    require_login();
    if (!is_admin()) {
        header('Location: ' . SITE_URL . '/index.php');
        exit();
    }
}

/**
 * Sanitize filename
 */
function sanitize_filename($filename) {
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '', $filename);
    return substr($filename, 0, 255);
}

/**
 * Validate file upload
 */
function validate_file_upload($file) {
    $errors = [];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "File upload error";
        return ['valid' => false, 'errors' => $errors];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        $errors[] = "File size exceeds maximum allowed size";
    }
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime, ALLOWED_IMAGE_TYPES)) {
        $errors[] = "Invalid file type. Only JPEG, PNG, GIF, and WebP images are allowed";
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors,
        'mime' => $mime
    ];
}

/**
 * Rate limiting function
 */
function check_rate_limit($action, $max_attempts = 10, $window = 3600) {
    $key = $action . '_' . get_client_ip();
    
    if (!isset($_SESSION['rate_limit'])) {
        $_SESSION['rate_limit'] = [];
    }
    
    $now = time();
    
    if (!isset($_SESSION['rate_limit'][$key])) {
        $_SESSION['rate_limit'][$key] = ['count' => 1, 'start' => $now];
        return true;
    }
    
    $data = $_SESSION['rate_limit'][$key];
    
    if ($now - $data['start'] > $window) {
        $_SESSION['rate_limit'][$key] = ['count' => 1, 'start' => $now];
        return true;
    }
    
    if ($data['count'] >= $max_attempts) {
        return false;
    }
    
    $_SESSION['rate_limit'][$key]['count']++;
    return true;
}
?>
