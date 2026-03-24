<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(SITE_URL . '/index.php');
}

$pageTitle = 'Login';
$errors = [];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        
        // Sanitize inputs
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        // Server-side validation
        if (empty($email)) {
            $errors[] = 'Email is required.';
        } elseif (!isValidEmail($email)) {
            $errors[] = 'Please enter a valid email address.';
        }
        
        if (empty($password)) {
            $errors[] = 'Password is required.';
        }
        
        // If no validation errors, attempt login
        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();
                
                if ($user && verifyPassword($password, $user['password_hash'])) {
                    
                    // Check if account is suspended
                    if ($user['status'] === 'suspended') {
                        $errors[] = 'Your account has been suspended. Please contact the administrator.';
                    } else {
                        // Login successful - set session variables
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_name'] = $user['name'];
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['role'] = $user['role'];
                        
                        // Redirect based on role
                        switch ($user['role']) {
                            case 'admin':
                                redirect(SITE_URL . '/admin/dashboard.php');
                                break;
                            case 'instructor':
                                redirect(SITE_URL . '/instructor/dashboard.php');
                                break;
                            case 'learner':
                                redirect(SITE_URL . '/learner/browse_sessions.php');
                                break;
                            default:
                                redirect(SITE_URL . '/index.php');
                        }
                    }
                    
                } else {
                    $errors[] = 'Invalid email or password.';
                }
                
            } catch (PDOException $e) {
                $errors[] = 'Database error. Please try again.';
            }
        }
    }
}

// Generate CSRF token
$csrf_token = generateCSRFToken();

include 'includes/header.php';
?>

<div class="container">
    <div class="auth-container">
        <div class="card auth-card">
            <div class="card-body p-5">
                <div class="text-center mb-4">
                    <h2><i class="fas fa-sign-in-alt text-success"></i> Login</h2>
                    <p class="text-muted">Welcome back to SkillShare Local</p>
                </div>
                
                <!-- Display Error Messages -->
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Login Form -->
                <form method="POST" action="" id="loginForm" novalidate>
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <!-- Email -->
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                        <input type="email" class="form-control form-control-lg" id="email" name="email" 
                            value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                            required autofocus>
                        <div class="invalid-feedback">Please enter a valid email address.</div>
                    </div>
                    
                    <!-- Password -->
                    <div class="mb-3">
                        <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                        <div class="input-group input-group-lg">
                            <input type="password" class="form-control" id="password" name="password" required>
                            <button class="btn btn-outline-secondary toggle-password" type="button" data-target="#password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="invalid-feedback">Please enter your password.</div>
                    </div>
                    
                    <!-- Remember Me (Optional) -->
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="remember" name="remember">
                        <label class="form-check-label" for="remember">Remember me</label>
                    </div>
                    
                    <!-- Submit Button -->
                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="fas fa-sign-in-alt"></i> Login
                        </button>
                    </div>
                    
                    <!-- Register Link -->
                    <div class="text-center">
                        <p class="mb-0">Don't have an account? <a href="register.php" class="text-success">Register here</a></p>
                    </div>
                </form>
                
            </div>
        </div>
    </div>
</div>

<!-- Client-side Validation Script -->
<script>
$(document).ready(function() {
    
    // Form validation
    $('#loginForm').on('submit', function(e) {
        let isValid = true;
        
        // Clear previous validation
        $(this).find('.is-invalid').removeClass('is-invalid');
        
        // Validate email
        const email = $('#email').val().trim();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            $('#email').addClass('is-invalid');
            isValid = false;
        }
        
        // Validate password
        const password = $('#password').val();
        if (password.length === 0) {
            $('#password').addClass('is-invalid');
            isValid = false;
        }
        
        // Prevent form submission if invalid
        if (!isValid) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        $(this).addClass('was-validated');
    });
    
    // Real-time email validation
    $('#email').on('blur', function() {
        const email = $(this).val().trim();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        
        if (email.length > 0 && !emailRegex.test(email)) {
            $(this).addClass('is-invalid');
        } else if (email.length > 0) {
            $(this).removeClass('is-invalid').addClass('is-valid');
        }
    });

    // Password show/hide toggle
    $('.toggle-password').on('click', function() {
        const input = $($(this).data('target'));
        const icon = $(this).find('i');

        if (input.attr('type') === 'password') {
            input.attr('type', 'text');
            icon.removeClass('fa-eye').addClass('fa-eye-slash');
        } else {
            input.attr('type', 'password');
            icon.removeClass('fa-eye-slash').addClass('fa-eye');
        }
    });
    
});
</script>

<?php include 'includes/footer.php'; ?>