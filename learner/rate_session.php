<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Require learner role
requireRole('learner');

$pageTitle = 'Rate Session';
$learner_id = $_SESSION['user_id'];
$booking_id = (int)($_GET['booking_id'] ?? 0);
$errors = [];
$success = '';

// Fetch booking and session details
try {
    $stmt = $pdo->prepare("
        SELECT 
            b.*,
            s.title,
            s.event_date,
            s.location,
            s.photo,
            s.category,
            u.name as instructor_name
        FROM bookings b
        JOIN sessions s ON b.session_id = s.id
        JOIN users u ON s.instructor_id = u.id
        WHERE b.id = ? AND b.learner_id = ? AND b.status = 'confirmed'
    ");
    $stmt->execute([$booking_id, $learner_id]);
    $booking = $stmt->fetch();
    
    if (!$booking) {
        header('Location: my_bookings.php');
        exit;
    }
    
    // Check if session is completed
    if (strtotime($booking['event_date']) > time()) {
        header('Location: my_bookings.php');
        exit;
    }
    
    // Check if already rated
    $stmt = $pdo->prepare("SELECT id FROM ratings WHERE booking_id = ?");
    $stmt->execute([$booking_id]);
    $existing_rating = $stmt->fetch();
    
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Process rating submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$existing_rating) {
    
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        
        $rating = (int)($_POST['rating'] ?? 0);
        $feedback = trim($_POST['feedback'] ?? '');
        
        // Validate rating
        if ($rating < 1 || $rating > 5) {
            $errors[] = 'Please select a rating between 1 and 5 stars.';
        }
        
        // Validate feedback (optional but if provided, must be reasonable length)
        if (!empty($feedback) && strlen($feedback) < 10) {
            $errors[] = 'Feedback must be at least 10 characters if provided.';
        }
        
        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO ratings (booking_id, rating, feedback, created_at)
                    VALUES (?, ?, ?, NOW())
                ");
                
                if ($stmt->execute([$booking_id, $rating, $feedback])) {
                    $success = 'Thank you for your feedback!';
                    $existing_rating = true;
                } else {
                    $errors[] = 'Failed to submit rating. Please try again.';
                }
                
            } catch (PDOException $e) {
                $errors[] = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

$csrf_token = generateCSRFToken();

include '../includes/header.php';
?>

<div class="container">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="my_bookings.php">My Bookings</a></li>
            <li class="breadcrumb-item active">Rate Session</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-md-8 offset-md-2">
            
            <!-- Success Message -->
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> <strong><?php echo $success; ?></strong>
                    <p class="mb-0 mt-2">Your rating helps other learners choose quality workshops.</p>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <div class="text-center mb-4">
                    <a href="my_bookings.php" class="btn btn-success">
                        <i class="fas fa-arrow-left"></i> Back to My Bookings
                    </a>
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

            <!-- Session Summary Card -->
            <div class="card shadow-sm mb-4">
                <div class="row g-0">
                    <div class="col-md-4">
                        
                        <img src="<?php echo getSessionPhotoUrl($booking['photo']); ?>"
                            class="img-fluid rounded-start h-100" 
                            style="object-fit: cover;"
                            alt="Session"
                            onerror="this.onerror=null; this.src='/skillshare_local/images/my_placeholder.jpg'">
                    </div>
                    <div class="col-md-8">
                        <div class="card-body">
                            <span class="badge bg-success mb-2"><?php echo htmlspecialchars($booking['category']); ?></span>
                            <h4 class="card-title"><?php echo htmlspecialchars($booking['title']); ?></h4>
                            <p class="text-muted mb-2">
                                <i class="fas fa-chalkboard-teacher"></i> 
                                Instructor: <strong><?php echo htmlspecialchars($booking['instructor_name']); ?></strong>
                            </p>
                            <p class="small mb-1">
                                <i class="fas fa-calendar"></i> <?php echo formatDateTime($booking['event_date']); ?>
                            </p>
                            <p class="small mb-0">
                                <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($booking['location']); ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($existing_rating): ?>
                <!-- Already Rated Message -->
                <div class="alert alert-info text-center">
                    <i class="fas fa-star fa-3x text-warning mb-3"></i>
                    <h5>You've already rated this session</h5>
                    <p class="mb-3">Thank you for your feedback!</p>
                    <a href="my_bookings.php" class="btn btn-success">
                        <i class="fas fa-arrow-left"></i> Back to My Bookings
                    </a>
                </div>
            <?php else: ?>
                <!-- Rating Form -->
                <div class="card shadow-sm">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="fas fa-star"></i> Rate Your Experience</h5>
                    </div>
                    <div class="card-body">
                        
                        <form method="POST" action="" id="ratingForm">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            <input type="hidden" name="rating" id="rating-value" value="0">

                            <!-- Star Rating -->
                            <div class="mb-4 text-center">
                                <label class="form-label fs-5">How would you rate this session?</label>
                                <div class="rating-input" style="font-size: 3rem; cursor: pointer;">
                                    <i class="far fa-star star" data-rating="1"></i>
                                    <i class="far fa-star star" data-rating="2"></i>
                                    <i class="far fa-star star" data-rating="3"></i>
                                    <i class="far fa-star star" data-rating="4"></i>
                                    <i class="far fa-star star" data-rating="5"></i>
                                </div>
                                <div id="rating-text" class="text-muted mt-2"></div>
                                <div class="invalid-feedback d-block" id="rating-error" style="display: none !important;">
                                    Please select a rating
                                </div>
                            </div>
                            
                            <hr>

                            <!-- Feedback Text -->
                            <div class="mb-4">
                                <label for="feedback" class="form-label">
                                    <i class="fas fa-comment"></i> Your Feedback (Optional)
                                </label>
                                <textarea class="form-control" id="feedback" name="feedback" rows="5"
                                        placeholder="Share your experience with this workshop. What did you learn? Would you recommend it to others?"
                                        maxlength="500"><?php echo htmlspecialchars($_POST['feedback'] ?? ''); ?></textarea>
                                <small class="text-muted">
                                    <span id="char-count">0</span> / 500 characters
                                </small>
                                <div class="invalid-feedback">
                                    Feedback must be at least 10 characters if provided.
                                </div>
                            </div>

                            <!-- Submit Buttons -->
                            <div class="d-flex justify-content-between">
                                <a href="my_bookings.php" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                                <button type="submit" class="btn btn-warning btn-lg">
                                    <i class="fas fa-paper-plane"></i> Submit Rating
                                </button>
                            </div>
                        </form>
                        
                    </div>
                </div>
            <?php endif; ?>
            
        </div>
    </div>
</div>

<!-- Rating JavaScript -->
<script>
$(document).ready(function() {
    
    const ratingTexts = {
        1: '⭐ Poor - Not satisfied',
        2: '⭐⭐ Fair - Below expectations',
        3: '⭐⭐⭐ Good - Met expectations',
        4: '⭐⭐⭐⭐ Very Good - Exceeded expectations',
        5: '⭐⭐⭐⭐⭐ Excellent - Outstanding!'
    };
    
    // Star rating interaction
    $('.rating-input').on('click', '.star', function() {
        const rating = $(this).data('rating');
        $('#rating-value').val(rating);
        $('#rating-text').text(ratingTexts[rating]).removeClass('text-muted').addClass('text-warning fw-bold');
        $('#rating-error').hide();
        
        // Update star display
        $('.rating-input .star').each(function(index) {
            if (index < rating) {
                $(this).removeClass('far').addClass('fas').css('color', '#ffc107');
            } else {
                $(this).removeClass('fas').addClass('far').css('color', '#dee2e6');
            }
        });
    });
    
    // Star hover effect
    $('.rating-input .star').hover(
        function() {
            const rating = $(this).data('rating');
            $('.rating-input .star').each(function(index) {
                if (index < rating) {
                    $(this).css('color', '#ffc107');
                } else {
                    $(this).css('color', '#dee2e6');
                }
            });
        },
        function() {
            const currentRating = parseInt($('#rating-value').val());
            $('.rating-input .star').each(function(index) {
                if (index < currentRating) {
                    $(this).css('color', '#ffc107');
                } else {
                    $(this).css('color', '#dee2e6');
                }
            });
        }
    );
    
    // Character counter for feedback
    $('#feedback').on('input', function() {
        const length = $(this).val().length;
        $('#char-count').text(length);
    });
    
    // Form validation
    $('#ratingForm').on('submit', function(e) {
        let isValid = true;
        
        // Validate rating
        const rating = parseInt($('#rating-value').val());
        if (rating < 1 || rating > 5) {
            $('#rating-error').show();
            isValid = false;
        } else {
            $('#rating-error').hide();
        }
        
        // Validate feedback if provided
        const feedback = $('#feedback').val().trim();
        if (feedback.length > 0 && feedback.length < 10) {
            $('#feedback').addClass('is-invalid');
            isValid = false;
        } else {
            $('#feedback').removeClass('is-invalid');
        }
        
        if (!isValid) {
            e.preventDefault();
            $('html, body').animate({
                scrollTop: $('#ratingForm').offset().top - 100
            }, 500);
        }
    });
    
});
</script>

<style>
.rating-input .star {
    color: #dee2e6;
    transition: color 0.2s;
}

.rating-input .star:hover {
    transform: scale(1.2);
}
</style>

<?php include '../includes/footer.php'; ?>