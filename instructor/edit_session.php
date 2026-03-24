<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Require instructor role
requireRole('instructor');

$pageTitle = 'Edit Session';
$instructor_id = $_SESSION['user_id'];
$errors = [];
$success = '';

// Get session ID from URL
$session_id = (int)($_GET['id'] ?? 0);

// Get categories from impact_factors table
try {
    $stmt = $pdo->query("SELECT skill_category FROM impact_factors ORDER BY skill_category");
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $categories = ['Composting', 'Gardening', 'DIY', 'Solar Basics', 'Water Conservation'];
}

// Fetch session data
try {
    $stmt = $pdo->prepare("SELECT * FROM sessions WHERE id = ? AND instructor_id = ?");
    $stmt->execute([$session_id, $instructor_id]);
    $session = $stmt->fetch();
    
    if (!$session) {
        header('Location: dashboard.php');
        exit;
    }
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Handle Unpublish/Delete
if (isset($_POST['action'])) {
    if ($_POST['action'] === 'unpublish' && verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        try {
            $stmt = $pdo->prepare("UPDATE sessions SET status = 'cancelled' WHERE id = ? AND instructor_id = ?");
            if ($stmt->execute([$session_id, $instructor_id])) {
                $success = 'Session unpublished successfully!';
                $session['status'] = 'cancelled';
            }
        } catch (PDOException $e) {
            $errors[] = 'Failed to unpublish session.';
        }
    } elseif ($_POST['action'] === 'delete' && verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        try {
            $stmt = $pdo->prepare("DELETE FROM sessions WHERE id = ? AND instructor_id = ?");
            if ($stmt->execute([$session_id, $instructor_id])) {
                header('Location: dashboard.php?deleted=1');
                exit;
            }
        } catch (PDOException $e) {
            $errors[] = 'Failed to delete session. It may have existing bookings.';
        }
    }
}

// Process form submission for UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action'])) {
    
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
        if (empty($title) || strlen($title) < 5 || strlen($title) > 200) {
            $errors[] = 'Title must be between 5-200 characters.';
        }
        
        if (empty($category) || !in_array($category, $categories)) {
            $errors[] = 'Invalid category selected.';
        }
        
        if (empty($description) || strlen($description) < 20) {
            $errors[] = 'Description must be at least 20 characters.';
        }
        
        if ($duration <= 0 || $duration > 480) {
            $errors[] = 'Duration must be between 1-480 minutes.';
        }
        
        if ($fee < 0 || $fee > 1000) {
            $errors[] = 'Fee must be between 0-1000 EUR.';
        }
        
        if (empty($location)) {
            $errors[] = 'Location is required.';
        }
        
        if ($capacity <= 0 || $capacity > 500) {
            $errors[] = 'Capacity must be between 1-500 people.';
        }
        
        if (empty($event_date)) {
            $errors[] = 'Event date is required.';
        } elseif (strtotime($event_date) === false) {
            $errors[] = 'Invalid event date format.';
        } elseif (strtotime($event_date) < time()) {
            $errors[] = 'Event date must be in the future.';
        }
        
        if (empty($sustainability_impact) || strlen($sustainability_impact) < 10) {
            $errors[] = 'Sustainability impact must be at least 10 characters.';
        }
        
        // Handle photo upload (optional)
        $photo = $session['photo']; // Keep existing photo by default
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $upload_result = uploadFile($_FILES['photo'], '../uploads/');
            if ($upload_result['success']) {
                $photo = $upload_result['filename'];
                // Delete old photo if it's not default
                if ($session['photo'] !== 'default-session.jpg' && file_exists('../uploads/' . $session['photo'])) {
                    unlink('../uploads/' . $session['photo']);
                }
            } else {
                $errors[] = $upload_result['message'];
            }
        }
        
        // Calculate remaining capacity
        $stmt = $pdo->prepare("SELECT COUNT(*) as booked FROM bookings WHERE session_id = ? AND status = 'confirmed'");
        $stmt->execute([$session_id]);
        $booked = $stmt->fetch()['booked'];
        $remaining_capacity = $capacity - $booked;
        
        if ($remaining_capacity < 0) {
            $errors[] = 'New capacity cannot be less than confirmed bookings (' . $booked . ').';
        }
        
        // If no errors, update session
        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("
                    UPDATE sessions SET
                        title = ?,
                        category = ?,
                        description = ?,
                        duration = ?,
                        fee = ?,
                        location = ?,
                        photo = ?,
                        capacity = ?,
                        remaining_capacity = ?,
                        event_date = ?,
                        sustainability_impact = ?
                    WHERE id = ? AND instructor_id = ?
                ");
                
                $result = $stmt->execute([
                    $title,
                    $category,
                    $description,
                    $duration,
                    $fee,
                    $location,
                    $photo,
                    $capacity,
                    $remaining_capacity,
                    $event_date,
                    $sustainability_impact,
                    $session_id,
                    $instructor_id
                ]);
                
                if ($result) {
                    $success = 'Session updated successfully!';
                    // Refresh session data
                    $stmt = $pdo->prepare("SELECT * FROM sessions WHERE id = ?");
                    $stmt->execute([$session_id]);
                    $session = $stmt->fetch();
                } else {
                    $errors[] = 'Failed to update session. Please try again.';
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
                    <h2><i class="fas fa-edit text-warning"></i> Edit Session</h2>
                    <p class="text-muted">Update your workshop details</p>
                </div>
                <a href="dashboard.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Status Badge -->
            <div class="alert alert-warning mb-3">
                <i class="fas fa-exclamation-circle"></i> <strong>Editing Mode:</strong> 
                Session Status: 
                <?php
                $statusClass = match($session['status']) {
                    'active' => 'success',
                    'completed' => 'secondary',
                    'cancelled' => 'danger',
                    default => 'secondary'
                };
                ?>
                <span class="badge bg-<?php echo $statusClass; ?>"><?php echo ucfirst($session['status']); ?></span>
            </div>

            <!-- Success Message -->
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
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

            <!-- Edit Session Form -->
            <div class="card shadow">
                <div class="card-body p-4">
                    <form method="POST" action="" enctype="multipart/form-data" id="editSessionForm" novalidate>
                        <!-- CSRF Token -->
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        
                        <!-- Basic Information Section -->
                        <h5 class="mb-3"><i class="fas fa-info-circle"></i> Basic Information</h5>
                        <hr>

                        <!-- Title -->
                        <div class="mb-3">
                            <label for="title" class="form-label">Session Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="title" name="title" 
                                value="<?php echo htmlspecialchars($session['title']); ?>"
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
                                            <?php echo ($session['category'] === $cat) ? 'selected' : ''; ?>>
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
                                    required minlength="20" maxlength="1000"><?php echo htmlspecialchars($session['description']); ?></textarea>
                            <div class="invalid-feedback">Please provide a description (20-1000 characters).</div>
                        </div>

                        <!-- Session Details Section -->
                        <h5 class="mb-3 mt-4"><i class="fas fa-cog"></i> Session Details</h5>
                        <hr>

                        <div class="row">
                            <!-- Duration -->
                            <div class="col-md-6 mb-3">
                                <label for="duration" class="form-label">Duration (minutes) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="duration" name="duration" 
                                    value="<?php echo htmlspecialchars($session['duration']); ?>"
                                    min="1" max="480" required>
                                <div class="invalid-feedback">Duration must be between 1-480 minutes.</div>
                            </div>

                            <!-- Fee -->
                            <div class="col-md-6 mb-3">
                                <label for="fee" class="form-label">Fee (EUR) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="fee" name="fee" 
                                    value="<?php echo htmlspecialchars($session['fee']); ?>"
                                    min="0" max="1000" step="0.01" required>
                                <div class="invalid-feedback">Fee must be between 0-1000 EUR.</div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Location -->
                            <div class="col-md-6 mb-3">
                                <label for="location" class="form-label">Location <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="location" name="location" 
                                    value="<?php echo htmlspecialchars($session['location']); ?>"
                                    required maxlength="100">
                                <div class="invalid-feedback">Please enter a location.</div>
                            </div>

                            <!-- Capacity -->
                            <div class="col-md-6 mb-3">
                                <label for="capacity" class="form-label">Capacity <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="capacity" name="capacity" 
                                    value="<?php echo htmlspecialchars($session['capacity']); ?>"
                                    min="1" max="500" required>
                                <div class="invalid-feedback">Capacity must be between 1-500 people.</div>
                                <?php
                                $stmt = $pdo->prepare("SELECT COUNT(*) as booked FROM bookings WHERE session_id = ? AND status = 'confirmed'");
                                $stmt->execute([$session_id]);
                                $confirmed_bookings = $stmt->fetch()['booked'];
                                if ($confirmed_bookings > 0):
                                ?>
                                    <small class="text-warning">
                                        <i class="fas fa-info-circle"></i> Currently <?php echo $confirmed_bookings; ?> confirmed bookings
                                    </small>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Event Date -->
                        <div class="mb-4">
                            <label for="event_date" class="form-label">Event Date & Time <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" id="event_date" name="event_date" 
                                value="<?php echo date('Y-m-d\TH:i', strtotime($session['event_date'])); ?>"
                                min="<?php echo date('Y-m-d\TH:i'); ?>" required>
                            <div class="invalid-feedback">Please select a future date and time.</div>
                        </div>
                        
                        <!-- Photo Upload Section -->
                        <h5 class="mb-3 mt-4"><i class="fas fa-camera"></i> Session Photo</h5>
                        <hr>

                        <!-- Current Photo -->
                        <div class="mb-3">
                            <label class="form-label">Current Photo:</label><br>
                            <?php
                                // Determine correct photo path based on filename pattern
                                $photo = $session['photo'];
                                
                                // If filename contains underscore followed by long timestamp, it's in uploads/
                                if (strpos($photo, '_') !== false && preg_match('/^[a-f0-9]+_\d+\./i', $photo)) {
                                    $photo_url = "/skillshare_local/uploads/" . $photo;
                                } else {
                                    // Simple filenames are in images/
                                    $photo_url = "/skillshare_local/images/" . $photo;
                                }
                            ?>
                            <!-- <img src="/skillshare_local/uploads/<?php echo htmlspecialchars($session['photo']); ?>"  -->
                            <img src="<?php echo htmlspecialchars($photo_url); ?>"
                                alt="Current photo" 
                                class="img-thumbnail"
                                style="max-width: 300px; max-height: 200px;"
                                onerror="this.onerror=null; this.src='/skillshare_local/images/my_placeholder.jpg'">
                        </div>

                        <div class="mb-4">
                            <label for="photo" class="form-label">Upload New Photo (optional)</label>
                            <input type="file" class="form-control" id="photo" name="photo" accept="image/*">
                            <small class="text-muted">Leave empty to keep current photo. Max 5MB.</small>
                            <div id="image-preview" class="mt-2"></div>
                        </div>

                        <!-- Sustainability Impact Section -->
                        <h5 class="mb-3 mt-4"><i class="fas fa-leaf"></i> Sustainability Impact</h5>
                        <hr>
                        
                        <div class="mb-4">
                            <label for="sustainability_impact" class="form-label">Impact Description <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="sustainability_impact" name="sustainability_impact" rows="3"
                                    required minlength="10" maxlength="500"><?php echo htmlspecialchars($session['sustainability_impact']); ?></textarea>
                            <div class="invalid-feedback">Please describe the environmental impact (10-500 characters).</div>
                        </div>

                        <!-- Submit Buttons -->
                        <hr>
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <a href="dashboard.php" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            </div>
                            <div class="d-flex gap-2">
                                <?php if ($session['status'] === 'active'): ?>
                                    <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#unpublishModal">
                                        <i class="fas fa-eye-slash"></i> Unpublish
                                    </button>
                                <?php endif; ?>
                                <button type="submit" class="btn btn-success btn-lg">
                                    <i class="fas fa-save"></i> Update Session
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Danger Zone -->
            <div class="card border-danger mt-4">
                <div class="card-header bg-danger text-white">
                    <i class="fas fa-exclamation-triangle"></i> Danger Zone
                </div>
                <div class="card-body">
                    <p class="text-muted mb-3">Once you delete a session, there is no going back. Please be certain.</p>
                    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal">
                        <i class="fas fa-trash"></i> Delete Session
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Unpublish Modal -->
<div class="modal fade" id="unpublishModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-eye-slash"></i> Unpublish Session</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to unpublish this session? It will no longer be visible to learners.</p>
                <p class="text-muted mb-0"><small>Existing bookings will remain, but no new bookings can be made.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" action="" style="display: inline;">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="action" value="unpublish">
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-eye-slash"></i> Unpublish
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-trash"></i> Delete Session</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p><strong>Warning:</strong> This action cannot be undone!</p>
                <p>Are you sure you want to permanently delete this session?</p>
                <p class="text-danger mb-0"><small><i class="fas fa-exclamation-triangle"></i> All associated bookings and ratings will also be deleted.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" action="" style="display: inline;">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="action" value="delete">
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash"></i> Delete Forever
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Client-side Validation Script -->
<script>
$(document).ready(function() {
    
    // Same validation as create session
    $('#editSessionForm').on('submit', function(e) {
        let isValid = true;
        $(this).find('.is-invalid').removeClass('is-invalid');
        
        // Validate all fields (same as create_session.php)
        const title = $('#title').val().trim();
        if (title.length < 5 || title.length > 200) {
            $('#title').addClass('is-invalid');
            isValid = false;
        }
        
        if ($('#category').val() === '') {
            $('#category').addClass('is-invalid');
            isValid = false;
        }
        
        const description = $('#description').val().trim();
        if (description.length < 20) {
            $('#description').addClass('is-invalid');
            isValid = false;
        }
        
        if (!isValid) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        $(this).addClass('was-validated');
    });
    
});
</script>

<?php include '../includes/footer.php'; ?>