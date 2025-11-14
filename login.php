<?php
$page_title = 'Login';
require_once 'includes/header.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } elseif (!check_rate_limit('login', 5, 300)) {
        $error = 'Too many login attempts. Please try again later.';
        log_security_event('LOGIN_RATE_LIMIT_EXCEEDED', ['ip' => get_client_ip()]);
    } else {
        $username = sanitize_input($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($username) || empty($password)) {
            $error = 'Please enter both username and password.';
        } else {
            $db = Database::getInstance();
            $conn = $db->getConnection();
            
            $stmt = $conn->prepare("
                SELECT user_id, username, email, password_hash, user_type, is_active, email_verified 
                FROM users 
                WHERE username = :username OR email = :username
            ");
            $stmt->execute(['username' => $username]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Check if account is locked
                if (is_account_locked($user['user_id'], $conn)) {
                    $error = 'Your account has been temporarily locked due to multiple failed login attempts. Please try again later.';
                    log_security_event('LOGIN_ATTEMPT_LOCKED_ACCOUNT', ['username' => $username], $user['user_id']);
                } elseif (!$user['is_active']) {
                    $error = 'Your account has been deactivated. Please contact support.';
                } elseif (!verify_password($password, $user['password_hash'])) {
                    record_failed_login($user['user_id'], $conn);
                    $error = 'Invalid username or password.';
                    log_security_event('LOGIN_FAILED', ['username' => $username], $user['user_id']);
                } else {
                    // Successful login
                    reset_failed_logins($user['user_id'], $conn);
                    
                    // Set session variables
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['user_type'] = $user['user_type'];
                    $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
                    
                    // Update last login
                    $stmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE user_id = :user_id");
                    $stmt->execute(['user_id' => $user['user_id']]);
                    
                    // Log successful login
                    log_security_event('LOGIN_SUCCESS', ['username' => $username], $user['user_id']);
                    
                    // Create session record
                    $session_id = session_id();
                    $expires_at = date('Y-m-d H:i:s', time() + ini_get('session.gc_maxlifetime'));
                    $stmt = $conn->prepare("
                        INSERT INTO user_sessions (session_id, user_id, ip_address, user_agent, expires_at)
                        VALUES (:session_id, :user_id, :ip, :user_agent, :expires_at)
                        ON DUPLICATE KEY UPDATE 
                        last_activity = NOW(), expires_at = :expires_at
                    ");
                    $stmt->execute([
                        'session_id' => $session_id,
                        'user_id' => $user['user_id'],
                        'ip' => get_client_ip(),
                        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                        'expires_at' => $expires_at
                    ]);
                    
                    set_flash_message('Welcome back, ' . htmlspecialchars($user['username']) . '!', 'success');
                    redirect(SITE_URL . '/dashboard.php');
                }
            } else {
                $error = 'Invalid username or password.';
                log_security_event('LOGIN_FAILED', ['username' => $username]);
            }
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-5">
                <div class="text-center mb-4">
                    <i class="bi bi-person-circle text-primary" style="font-size: 4rem;"></i>
                    <h2 class="mt-3">Login to Your Account</h2>
                    <p class="text-muted">Welcome back! Please enter your credentials.</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <?php echo csrf_token_field(); ?>
                    
                    <div class="mb-3">
                        <label for="username" class="form-label">Username or Email</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" class="form-control" id="username" name="username" 
                                   value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" 
                                   required autofocus>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="remember" name="remember">
                        <label class="form-check-label" for="remember">Remember me</label>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-box-arrow-in-right"></i> Login
                        </button>
                    </div>
                </form>
                
                <hr class="my-4">
                
                <div class="text-center">
                    <p class="mb-2">
                        <a href="forgot-password.php" class="text-decoration-none">
                            <i class="bi bi-key"></i> Forgot your password?
                        </a>
                    </p>
                    <p class="mb-0">
                        Don't have an account? 
                        <a href="register.php" class="text-decoration-none">
                            <strong>Sign up here</strong>
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
