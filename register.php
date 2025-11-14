<?php
$page_title = 'Register';
require_once 'includes/header.php';

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } elseif (!check_rate_limit('register', 3, 3600)) {
        $error = 'Too many registration attempts. Please try again later.';
    } else {
        $username = sanitize_input($_POST['username'] ?? '');
        $email = sanitize_input($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $first_name = sanitize_input($_POST['first_name'] ?? '');
        $last_name = sanitize_input($_POST['last_name'] ?? '');
        $user_type = sanitize_input($_POST['user_type'] ?? 'buyer');
        $agree_terms = isset($_POST['agree_terms']);
        
        // Validation
        if (empty($username) || empty($email) || empty($password) || empty($first_name) || empty($last_name)) {
            $error = 'All fields are required.';
        } elseif (!$agree_terms) {
            $error = 'You must agree to the Terms of Service and Privacy Policy.';
        } elseif (strlen($username) < 3 || strlen($username) > 50) {
            $error = 'Username must be between 3 and 50 characters.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $error = 'Username can only contain letters, numbers, and underscores.';
        } elseif (!validate_email($email)) {
            $error = 'Please enter a valid email address.';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } else {
            $password_validation = validate_password($password);
            if (!$password_validation['valid']) {
                $error = implode('<br>', $password_validation['errors']);
            } else {
                $db = Database::getInstance();
                $conn = $db->getConnection();
                
                // Check if username exists
                $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = :username");
                $stmt->execute(['username' => $username]);
                if ($stmt->fetch()) {
                    $error = 'Username already exists. Please choose another.';
                } else {
                    // Check if email exists
                    $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = :email");
                    $stmt->execute(['email' => $email]);
                    if ($stmt->fetch()) {
                        $error = 'Email address already registered.';
                    } else {
                        // Create user
                        $password_hash = hash_password($password);
                        
                        try {
                            $stmt = $conn->prepare("
                                INSERT INTO users (username, email, password_hash, first_name, last_name, user_type)
                                VALUES (:username, :email, :password_hash, :first_name, :last_name, :user_type)
                            ");
                            
                            $stmt->execute([
                                'username' => $username,
                                'email' => $email,
                                'password_hash' => $password_hash,
                                'first_name' => $first_name,
                                'last_name' => $last_name,
                                'user_type' => $user_type
                            ]);
                            
                            $user_id = $conn->lastInsertId();
                            
                            // Log registration
                            log_security_event('USER_REGISTERED', [
                                'username' => $username,
                                'email' => $email,
                                'user_type' => $user_type
                            ], $user_id);
                            
                            // TODO: Send verification email
                            
                            $success = true;
                            set_flash_message('Registration successful! You can now login.', 'success');
                            
                            // Redirect after 2 seconds
                            header("refresh:2;url=" . SITE_URL . "/login.php");
                            
                        } catch (PDOException $e) {
                            $error = 'Registration failed. Please try again.';
                            error_log("Registration error: " . $e->getMessage());
                        }
                    }
                }
            }
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-7">
        <div class="card shadow-sm">
            <div class="card-body p-5">
                <div class="text-center mb-4">
                    <i class="bi bi-person-plus-fill text-primary" style="font-size: 4rem;"></i>
                    <h2 class="mt-3">Create Your Account</h2>
                    <p class="text-muted">Join our community of reptile enthusiasts</p>
                </div>
                
                <?php if ($success): ?>
                    <div class="alert alert-success" role="alert">
                        <i class="bi bi-check-circle"></i> 
                        <strong>Registration successful!</strong> Redirecting to login page...
                    </div>
                <?php elseif ($error): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!$success): ?>
                <form method="POST" action="" id="registerForm">
                    <?php echo csrf_token_field(); ?>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="first_name" class="form-label">First Name *</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" 
                                   value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="last_name" class="form-label">Last Name *</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" 
                                   value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="username" class="form-label">Username *</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" class="form-control" id="username" name="username" 
                                   value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                                   pattern="[a-zA-Z0-9_]{3,50}" 
                                   title="3-50 characters, letters, numbers, and underscores only" required>
                        </div>
                        <small class="form-text text-muted">3-50 characters, letters, numbers, and underscores only</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address *</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">Password *</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <small class="form-text text-muted">
                            Must be at least <?php echo PASSWORD_MIN_LENGTH; ?> characters with uppercase, lowercase, number, and special character
                        </small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm Password *</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="user_type" class="form-label">I want to *</label>
                        <select class="form-select" id="user_type" name="user_type" required>
                            <option value="buyer" <?php echo (($_POST['user_type'] ?? 'buyer') === 'buyer') ? 'selected' : ''; ?>>
                                Buy only
                            </option>
                            <option value="seller" <?php echo (($_POST['user_type'] ?? '') === 'seller') ? 'selected' : ''; ?>>
                                Buy and Sell
                            </option>
                        </select>
                        <small class="form-text text-muted">Sellers need to subscribe to a plan to list items</small>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="agree_terms" name="agree_terms" required>
                        <label class="form-check-label" for="agree_terms">
                            I agree to the <a href="terms.php" target="_blank">Terms of Service</a> and 
                            <a href="privacy.php" target="_blank">Privacy Policy</a> *
                        </label>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-person-check"></i> Create Account
                        </button>
                    </div>
                </form>
                
                <hr class="my-4">
                
                <div class="text-center">
                    <p class="mb-0">
                        Already have an account? 
                        <a href="login.php" class="text-decoration-none">
                            <strong>Login here</strong>
                        </a>
                    </p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('registerForm')?.addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    const confirm = document.getElementById('confirm_password').value;
    
    if (password !== confirm) {
        e.preventDefault();
        alert('Passwords do not match!');
        return false;
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
