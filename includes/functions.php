<?php
// Helper Functions

// sheck if user logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// check if user has specific role
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

// redirect to login if not authenticated
function requireLogin() {
    if(!isLoggedIn()) {
        header('Location: ' . SITE_URL . '/login.php');
        exit;
    }
}

// redirect to specific page based on role
function requireRole($role) {
    requireLogin();
    if(!hasRole($role)) {
        header('Location: ' . SITE_URL . '/index.php');
        exit;
    }
}

// sanitize input data
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// validate email format
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// hash password securely
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// verify password against hash
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Generate CSRF token
function generateCSRFToken() {
    // A random token is stored in the session and included in each form.
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verify CSRF token
function verifyCSRFToken($token) {
    // When the form is submitted, it’s checked to ensure the request came from  site.
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// display error message
function showError($message) {
    return '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                ' . sanitize($message) . '
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>';
}

// Redirect helper
// helper to redirect to any page safely.
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

// Get user data from session
// Returns the currently logged-in user’s info from session.
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'],
        'name' => $_SESSION['user_name'],
        'email' => $_SESSION['user_email'],
        'role' => $_SESSION['role']
    ];
}

//  Format date for display
function formatDate($date) {
    return date('F j, Y', strtotime($date));
}

// Format datetime for display (with time)
function formatDateTime($datetime) {
    return date('F j, Y \a\t g:i A', strtotime($datetime));
}

//  Check if session is completed event_date has passed
// Checks if a workshop’s event date has passed → marks as completed.
function isSessionCompleted($event_date) {
    return strtotime($event_date) < time();
}

// Upload file for session photos
function uploadFile($file, $targetDir = 'uploads/') {
    $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
    $maxSize = 5 * 1024 * 1024; // 5MB
    
    // Check if file was uploaded
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload error'];
    }
    
    // Check file type
    if (!in_array($file['type'], $allowedTypes)) {
        return ['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, GIF allowed'];
    }
    
    // Check file size
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'message' => 'File too large. Maximum 5MB'];
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $targetPath = $targetDir . $filename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => true, 'filename' => $filename];
    }
    
    return ['success' => false, 'message' => 'Failed to save file'];
}

// Get correct session image URL
function getSessionPhotoUrl($photo) {
    // If empty or null → use placeholder
    if (empty($photo)) {
        return SITE_URL . '/images/my_placeholder.jpg';
    }

    // Uploaded images (uniqid_timestamp.ext)
    if (
        strpos($photo, '_') !== false &&
        preg_match('/^[a-f0-9]+_\d+\.(jpg|jpeg|png|gif)$/i', $photo)
    ) {
        return SITE_URL . '/uploads/' . $photo;
    }

    // Default / static images
    return SITE_URL . '/images/' . $photo;
}


?>