<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(SITE_URL . '/index.php');
}

$pageTitle = 'Register';
$errors = [];
$success = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        
        // Sanitize inputs (but NOT passwords!)
        $name = sanitize($_POST['name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? ''; // Never sanitize or trim passwords
        $confirm_password = $_POST['confirm_password'] ?? ''; // Never sanitize or trim passwords
        $role = sanitize($_POST['role'] ?? '');
        
        // Server-side validation
        
        // Validate name
        if (empty($name)) {
            $errors[] = 'Name is required.';
        } elseif (strlen($name) < 3) {
            $errors[] = 'Name must be at least 3 characters long.';
        } elseif (strlen($name) > 100) {
            $errors[] = 'Name must not exceed 100 characters.';
        }
        
        // Validate email
        if (empty($email)) {
            $errors[] = 'Email is required.';
        } elseif (!isValidEmail($email)) {
            $errors[] = 'Please enter a valid email address.';
        } else {
            // Check if email already exists
            try {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $errors[] = 'This email is already registered.';
                }
            } catch (PDOException $e) {
                $errors[] = 'Database error. Please try again.';
            }
        }
        
        // Validate password
        if (empty($password)) {
            $errors[] = 'Password is required.';
        } elseif (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters long.';
        } elseif (strlen($password) > 255) {
            $errors[] = 'Password is too long.';
        }
        
        // Validate password confirmation
        if (empty($confirm_password)) {
            $errors[] = 'Please confirm your password.';
        } elseif ($password !== $confirm_password) {
            $errors[] = 'Passwords do not match.';
        }
        
        // Validate role
        if (empty($role)) {
            $errors[] = 'Please select a role.';
        } elseif (!in_array($role, ['instructor', 'learner'])) {
            $errors[] = 'Invalid role selected.';
        }
        
        // If no errors, register the user
        if (empty($errors)) {
            try {
                $password_hash = hashPassword($password);
                
                $stmt = $pdo->prepare("
                    INSERT INTO users (name, email, password_hash, role, status, created_at) 
                    VALUES (?, ?, ?, ?, 'active', NOW())
                ");
                
                if ($stmt->execute([$name, $email, $password_hash, $role])) {
                    $success = 'Registration successful! You can now login.';
                    
                } else {
                    $errors[] = 'Registration failed. Please try again.';
                }
                
            } catch (PDOException $e) {
                $errors[] = 'Database error: ' . $e->getMessage();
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
                    <h2><i class="fas fa-user-plus text-success"></i> Register</h2>
                    <p class="text-muted">Join SkillShare Local community</p>
                </div>
                
                <!-- Display Success Message -->
                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                        <a href="login.php" class="alert-link">Click here to login</a>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Display Error Messages -->
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle"></i>
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Registration Form -->
                <form method="POST" action="" id="registerForm" novalidate>
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <!-- Name -->
                    <div class="mb-3">
                        <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" 
                            value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                            required minlength="3" maxlength="100">
                        <div class="invalid-feedback">Please enter your full name (min 3 characters).</div>
                    </div>
                    
                    <!-- Email -->
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="email" name="email" 
                            value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                            required>
                        <div class="invalid-feedback">Please enter a valid email address.</div>
                    </div>
                    
                    <!-- Password -->
                    <div class="mb-3">
                        <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="password" name="password" 
                                required minlength="6" maxlength="255">
                            <button class="btn btn-outline-secondary toggle-password" type="button" data-target="#password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="invalid-feedback">Password must be at least 6 characters long.</div>
                        <small class="text-muted">Minimum 6 characters</small>
                    </div>
                    
                    <!-- Confirm Password -->
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                required minlength="6">
                            <button class="btn btn-outline-secondary toggle-password" type="button" data-target="#confirm_password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="invalid-feedback">Passwords must match.</div>
                    </div>
                    
                    <!-- Role Selection -->
                    <div class="mb-4">
                        <label class="form-label">I want to register as: <span class="text-danger">*</span></label>
                        
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="role" id="role_learner" 
                                value="learner" <?php echo (isset($_POST['role']) && $_POST['role'] === 'learner') ? 'checked' : ''; ?> required>
                            <label class="form-check-label" for="role_learner">
                                <strong>Learner</strong> - I want to learn sustainable skills
                            </label>
                        </div>
                        
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="role" id="role_instructor" 
                                value="instructor" <?php echo (isset($_POST['role']) && $_POST['role'] === 'instructor') ? 'checked' : ''; ?> required>
                            <label class="form-check-label" for="role_instructor">
                                <strong>Instructor</strong> - I want to teach and share my skills
                            </label>
                        </div>
                        <div class="invalid-feedback">Please select a role.</div>
                    </div>
                    
                    <!-- Submit Button -->
                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="fas fa-user-check"></i> Register
                        </button>
                    </div>
                    
                    <!-- Login Link -->
                    <div class="text-center">
                        <p class="mb-0">Already have an account? <a href="login.php" class="text-success">Login here</a></p>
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
    $('#registerForm').on('submit', function(e) {
        let isValid = true;
        
        // Clear previous validation
        $(this).find('.is-invalid').removeClass('is-invalid');
        
        // Validate name
        const name = $('#name').val().trim();
        if (name.length < 3) {
            $('#name').addClass('is-invalid');
            isValid = false;
        }
        
        // Validate email
        const email = $('#email').val().trim();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            $('#email').addClass('is-invalid');
            isValid = false;
        }
        
        // Validate password
        const password = $('#password').val();
        if (password.length < 6) {
            $('#password').addClass('is-invalid');
            isValid = false;
        }
        
        // Validate password confirmation
        const confirmPassword = $('#confirm_password').val();
        if (password !== confirmPassword) {
            $('#confirm_password').addClass('is-invalid');
            $('#confirm_password').siblings('.invalid-feedback').text('Passwords do not match.');
            isValid = false;
        }
        
        // Validate role selection
        if (!$('input[name="role"]:checked').val()) {
            $('input[name="role"]').addClass('is-invalid');
            isValid = false;
        }
        
        // Prevent form submission if invalid
        if (!isValid) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        $(this).addClass('was-validated');
    });
    
    // Real-time password match validation
    $('#confirm_password').on('input', function() {
        const password = $('#password').val();
        const confirmPassword = $(this).val();
        
        if (confirmPassword.length > 0) {
            if (password === confirmPassword) {
                $(this).removeClass('is-invalid').addClass('is-valid');
                $(this).siblings('.invalid-feedback').text('');
            } else {
                $(this).removeClass('is-valid').addClass('is-invalid');
                $(this).siblings('.invalid-feedback').text('Passwords do not match.');
            }
        }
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