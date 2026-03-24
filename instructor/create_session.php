<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Require instructor role
requireRole('instructor');

$pageTitle = 'Create Session';
$instructor_id = $_SESSION['user_id'];
$errors = [];
$success = '';

// Get categories from impact_factors table
try {
    $stmt = $pdo->query("SELECT skill_category FROM impact_factors ORDER BY skill_category");
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $categories = ['Composting', 'Gardening', 'DIY', 'Solar Basics', 'Water Conservation'];
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        
        // Sanitize inputs
        $title = sanitize($_POST['title'] ?? '');
        $category = sanitize($_POST['category'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $duration = (int)($_POST['duration'] ?? 0);
        $fee = floatval($_POST['fee'] ?? 0);
        $location = sanitize($_POST['location'] ?? '');
        $capacity = (int)($_POST['capacity'] ?? 0);
        $event_date = sanitize($_POST['event_date'] ?? '');
        $sustainability_impact = sanitize($_POST['sustainability_impact'] ?? '');
        
        // Server-side validation
        
        // Validate title
        if (empty($title)) {
            $errors[] = 'Title is required.';
        } elseif (strlen($title) < 5) {
            $errors[] = 'Title must be at least 5 characters long.';
        } elseif (strlen($title) > 200) {
            $errors[] = 'Title must not exceed 200 characters.';
        }
        
        // Validate category
        if (empty($category)) {
            $errors[] = 'Category is required.';
        } elseif (!in_array($category, $categories)) {
            $errors[] = 'Invalid category selected.';
        }
        
        // Validate description
        if (empty($description)) {
            $errors[] = 'Description is required.';
        } elseif (strlen($description) < 20) {
            $errors[] = 'Description must be at least 20 characters long.';
        }
        
        // Validate duration
        if ($duration <= 0) {
            $errors[] = 'Duration must be greater than 0 minutes.';
        } elseif ($duration > 480) {
            $errors[] = 'Duration cannot exceed 8 hours (480 minutes).';
        }
        
        // Validate fee
        if ($fee < 0) {
            $errors[] = 'Fee cannot be negative.';
        } elseif ($fee > 1000) {
            $errors[] = 'Fee cannot exceed €1000.';
        }
        
        // Validate location
        if (empty($location)) {
            $errors[] = 'Location is required.';
        }
        
        // Validate capacity
        if ($capacity <= 0) {
            $errors[] = 'Capacity must be at least 1 person.';
        } elseif ($capacity > 500) {
            $errors[] = 'Capacity cannot exceed 500 people.';
        }
        
        // Validate event date
        if (empty($event_date)) {
            $errors[] = 'Event date is required.';
        } else {
            $event_timestamp = strtotime($event_date);
            if ($event_timestamp === false) {
                $errors[] = 'Invalid event date format.';
            } elseif ($event_timestamp < time()) {
                $errors[] = 'Event date must be in the future.';
            }
        }
        
        // Validate sustainability impact
        if (empty($sustainability_impact)) {
            $errors[] = 'Sustainability impact description is required.';
        } elseif (strlen($sustainability_impact) < 10) {
            $errors[] = 'Sustainability impact must be at least 10 characters.';
        }
        
        // Handle photo upload
        $photo = 'my_placeholder.jpg';
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $upload_result = uploadFile($_FILES['photo'], $_SERVER['DOCUMENT_ROOT'] . "/skillshare_local/uploads/");
            if ($upload_result['success']) {
                $photo = $upload_result['filename'];
            } else {
                $errors[] = $upload_result['message'];
            }
        }
        
        // If no errors, insert session
        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO sessions (
                        instructor_id, title, category, description, duration, 
                        fee, location, photo, capacity, remaining_capacity, 
                        status, event_date, sustainability_impact, created_at
                    ) VALUES (
                        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, ?, NOW()
                    )
                ");
                
                $result = $stmt->execute([
                    $instructor_id, 
                    $title, 
                    $category, 
                    $description, 
                    $duration,
                    $fee, 
                    $location, 
                    $photo, 
                    $capacity, 
                    $capacity, // remaining_capacity same as capacity initially
                    $event_date,
                    $sustainability_impact
                ]);
                
                if ($result) {
                    $success = 'Session created successfully!';
                    // Redirect to dashboard after 2 seconds
                    header('refresh:2;url=dashboard.php');
                } else {
                    $errors[] = 'Failed to create session. Please try again.';
                }
                
            } catch (PDOException $e) {
                $errors[] = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Generate CSRF token
$csrf_token = generateCSRFToken();

include '../includes/header.php';
?>

<div class="container">
    <div class="row">
        <div class="col-md-10 offset-md-1">
            
            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2><i class="fas fa-plus-circle text-success"></i> Create New Session</h2>
                    <p class="text-muted">Share your sustainable skills with the community</p>
                </div>
                <a href="dashboard.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Success Message -->
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    <p class="mb-0 mt-2">Redirecting to dashboard...</p>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Error Messages -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle"></i> <strong>Please fix the following errors:</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Create Session Form -->
            <div class="card shadow">
                <div class="card-body p-4">
                    <form method="POST" action="" enctype="multipart/form-data" id="createSessionForm" novalidate>
                        <!-- CSRF Token -->
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        
                        <!-- Basic Information Section -->
                        <h5 class="mb-3"><i class="fas fa-info-circle"></i> Basic Information</h5>
                        <hr>

                        <!-- Title -->
                        <div class="mb-3">
                            <label for="title" class="form-label">Session Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="title" name="title" 
                                value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>"
                                placeholder="e.g., Home Composting 101"
                                required minlength="5" maxlength="200">
                            <div class="invalid-feedback">Please enter a title (5-200 characters).</div>
                        </div>

                        <!-- Category -->
                        <div class="mb-3">
                            <label for="category" class="form-label">Category <span class="text-danger">*</span></label>
                            <select class="form-select" id="category" name="category" required>
                                <option value="">Select a category...</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat); ?>"
                                            <?php echo (isset($_POST['category']) && $_POST['category'] === $cat) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Please select a category.</div>
                        </div>

                        <!-- Description -->
                        <div class="mb-4">
                            <label for="description" class="form-label">Description <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="description" name="description" rows="4"
                                    placeholder="Describe what learners will learn in this session..."
                                    required minlength="20" maxlength="1000"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                            <div class="invalid-feedback">Please provide a description (20-1000 characters).</div>
                            <small class="text-muted">Minimum 20 characters</small>
                        </div>

                        <!-- Session Details Section -->
                        <h5 class="mb-3 mt-4"><i class="fas fa-cog"></i> Session Details</h5>
                        <hr>
                        
                        <div class="row">
                            <!-- Duration -->
                            <div class="col-md-6 mb-3">
                                <label for="duration" class="form-label">Duration (minutes) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="duration" name="duration" 
                                    value="<?php echo htmlspecialchars($_POST['duration'] ?? '90'); ?>"
                                    min="1" max="480" required>
                                <div class="invalid-feedback">Duration must be between 1-480 minutes.</div>
                                <small class="text-muted">Recommended: 60-180 minutes</small>
                            </div>

                            <!-- Fee -->
                            <div class="col-md-6 mb-3">
                                <label for="fee" class="form-label">Fee (EUR) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="fee" name="fee" 
                                    value="<?php echo htmlspecialchars($_POST['fee'] ?? '0'); ?>"
                                    min="0" max="1000" step="0.01" required>
                                <div class="invalid-feedback">Fee must be between 0-1000 EUR.</div>
                                <small class="text-muted">Enter 0 for free sessions</small>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Location -->
                            <div class="col-md-6 mb-3">
                                <label for="location" class="form-label">Location <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="location" name="location" 
                                    value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>"
                                    placeholder="e.g., Nicosia, Limassol, or Online"
                                    required maxlength="100">
                                <div class="invalid-feedback">Please enter a location.</div>
                                <small class="text-muted">City name or "Online"</small>
                            </div>

                            <!-- Capacity -->
                            <div class="col-md-6 mb-3">
                                <label for="capacity" class="form-label">Capacity <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="capacity" name="capacity" 
                                    value="<?php echo htmlspecialchars($_POST['capacity'] ?? '20'); ?>"
                                    min="1" max="500" required>
                                <div class="invalid-feedback">Capacity must be between 1-500 people.</div>
                                <small class="text-muted">Maximum number of participants</small>
                            </div>
                        </div>

                        <!-- Event Date -->
                        <div class="mb-4">
                            <label for="event_date" class="form-label">Event Date & Time <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" id="event_date" name="event_date" 
                                value="<?php echo htmlspecialchars($_POST['event_date'] ?? ''); ?>"
                                min="<?php echo date('Y-m-d\TH:i'); ?>" required>
                            <div class="invalid-feedback">Please select a future date and time.</div>
                        </div>

                        <!-- Photo Upload Section -->
                        <h5 class="mb-3 mt-4"><i class="fas fa-camera"></i> Session Photo</h5>
                        <hr>
                        
                        <div class="mb-4">
                            <label for="photo" class="form-label">Upload Photo</label>
                            <input type="file" class="form-control" id="photo" name="photo" accept="image/*">
                            <small class="text-muted">Recommended: 800x600px, JPG/PNG, max 5MB</small>
                            <div id="image-preview" class="mt-2"></div>
                        </div>

                        <!-- Sustainability Impact Section -->
                        <h5 class="mb-3 mt-4"><i class="fas fa-leaf"></i> Sustainability Impact</h5>
                        <hr>
                        
                        <div class="mb-4">
                            <label for="sustainability_impact" class="form-label">Impact Description <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="sustainability_impact" name="sustainability_impact" rows="3"
                                    placeholder="Describe how this session contributes to sustainability (e.g., 'Teaches food waste-reduction technique')"
                                    required minlength="10" maxlength="500"><?php echo htmlspecialchars($_POST['sustainability_impact'] ?? ''); ?></textarea>
                            <div class="invalid-feedback">Please describe the environmental impact (10-500 characters).</div>
                            <small class="text-muted">Explain how learners will contribute to sustainability</small>
                        </div>

                        <!-- Submit Buttons -->
                        <hr>
                        <div class="d-flex justify-content-between">
                            <a href="dashboard.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="fas fa-check-circle"></i> Create Session
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Client-side Validation Script -->
<script>
$(document).ready(function() {
    
    // Form validation
    $('#createSessionForm').on('submit', function(e) {
        let isValid = true;
        
        // Clear previous validation
        $(this).find('.is-invalid').removeClass('is-invalid');
        
        // Validate title
        const title = $('#title').val().trim();
        if (title.length < 5 || title.length > 200) {
            $('#title').addClass('is-invalid');
            isValid = false;
        }
        
        // Validate category
        if ($('#category').val() === '') {
            $('#category').addClass('is-invalid');
            isValid = false;
        }
        
        // Validate description
        const description = $('#description').val().trim();
        if (description.length < 20) {
            $('#description').addClass('is-invalid');
            isValid = false;
        }
        
        // Validate duration
        const duration = parseInt($('#duration').val());
        if (duration < 1 || duration > 480) {
            $('#duration').addClass('is-invalid');
            isValid = false;
        }
        
        // Validate fee
        const fee = parseFloat($('#fee').val());
        if (fee < 0 || fee > 1000) {
            $('#fee').addClass('is-invalid');
            isValid = false;
        }
        
        // Validate location
        if ($('#location').val().trim() === '') {
            $('#location').addClass('is-invalid');
            isValid = false;
        }
        
        // Validate capacity
        const capacity = parseInt($('#capacity').val());
        if (capacity < 1 || capacity > 500) {
            $('#capacity').addClass('is-invalid');
            isValid = false;
        }
        
        // Validate event date
        const eventDate = new Date($('#event_date').val());
        const now = new Date();
        if (!$('#event_date').val() || eventDate <= now) {
            $('#event_date').addClass('is-invalid');
            isValid = false;
        }
        
        // Validate sustainability impact
        const impact = $('#sustainability_impact').val().trim();
        if (impact.length < 10) {
            $('#sustainability_impact').addClass('is-invalid');
            isValid = false;
        }
        
        // Prevent form submission if invalid
        if (!isValid) {
            e.preventDefault();
            e.stopPropagation();
            
            // Scroll to first error
            const firstError = $('.is-invalid').first();
            if (firstError.length) {
                $('html, body').animate({
                    scrollTop: firstError.offset().top - 100
                }, 500);
            }
        }
        
        $(this).addClass('was-validated');
    });
    
});
</script>

<?php include '../includes/footer.php'; ?>