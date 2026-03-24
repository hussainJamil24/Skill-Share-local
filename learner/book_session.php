<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Require learner role
requireRole('learner');

$pageTitle = 'Book Session';
$learner_id = $_SESSION['user_id'];
$session_id = (int)($_GET['id'] ?? 0);
$errors = [];
$success = '';

// Fetch session details
try {
    $stmt = $pdo->prepare("
        SELECT s.*, u.name as instructor_name,
            COALESCE(AVG(r.rating), 0) as avg_rating,
            COUNT(DISTINCT r.id) as rating_count
        FROM sessions s
        JOIN users u ON s.instructor_id = u.id
        LEFT JOIN bookings b ON s.id = b.session_id
        LEFT JOIN ratings r ON b.id = r.booking_id
        WHERE s.id = ? AND s.status = 'active'
        GROUP BY s.id
    ");
    $stmt->execute([$session_id]);
    $session = $stmt->fetch();
    
    if (!$session) {
        header('Location: browse_sessions.php');
        exit;
    }
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Check if already booked
try {
    $stmt = $pdo->prepare("SELECT status FROM bookings WHERE session_id = ? AND learner_id = ?");
    $stmt->execute([$session_id, $learner_id]);
    $existing_booking = $stmt->fetch();
} catch (PDOException $e) {
    $existing_booking = null;
}

// Process booking

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } elseif ($existing_booking) {
        $errors[] = 'You have already booked this session.';
    } elseif ($session['remaining_capacity'] <= 0) {
        $errors[] = 'This session is full.';
    } else {
        try {
            // Insert booking
            $stmt = $pdo->prepare("
                INSERT INTO bookings (session_id, learner_id, status, booking_date)
                VALUES (?, ?, 'pending', NOW())
            ");
            
            if ($stmt->execute([$session_id, $learner_id])) {
                $success = 'Booking request sent! Waiting for instructor approval.';
                // Refresh existing_booking check
                $stmt = $pdo->prepare("SELECT status FROM bookings WHERE session_id = ? AND learner_id = ?");
                $stmt->execute([$session_id, $learner_id]);
                $existing_booking = $stmt->fetch();
            } else {
                $errors[] = 'Failed to create booking. Please try again.';
            }
            
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}


$csrf_token = generateCSRFToken();

include '../includes/header.php';
?>

<div class="container">
    <!-- Page Header -->
    <div class="mb-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="browse_sessions.php">Browse Sessions</a></li>
                <li class="breadcrumb-item active">Book Session</li>
            </ol>
        </nav>
    </div>

    <div class="row">
        <div class="col-md-8">
            
            <!-- Success Message -->
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> <strong>Success!</strong> <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Error Messages -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle"></i> <strong>Error!</strong>
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Session Details Card -->
            <div class="card shadow-sm mb-4">
                <?php
                    // Determine correct photo path
                    $photo = $session['photo'];
                    if (strpos($photo, '_') !== false && preg_match('/^[a-f0-9]+_\d+\./i', $photo)) {
                        $photo_url = "/skillshare_local/uploads/" . $photo;
                    } else {
                        $photo_url = "/skillshare_local/images/" . $photo;
                    }
                ?>
                <img  src="<?php echo htmlspecialchars($photo_url); ?>" 
                    class="card-img-top" 
                    alt="<?php echo htmlspecialchars($session['title']); ?>"
                    style="height: 300px; object-fit: cover;"
                    onerror="this.onerror=null; this.src='/skillshare_local/images/my_placeholder.jpg'">
                
                <div class="card-body">
                    
                    <!-- Title and Category -->
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <h2><?php echo htmlspecialchars($session['title']); ?></h2>
                        <span class="badge bg-success fs-6"><?php echo htmlspecialchars($session['category']); ?></span>
                    </div>
                    
                    <!-- Instructor -->
                    <p class="lead">
                        <i class="fas fa-chalkboard-teacher text-success"></i> 
                        Instructor: <strong><?php echo htmlspecialchars($session['instructor_name']); ?></strong>
                    </p>

                    <!-- Rating -->
                    <div class="mb-3">
                        <?php if ($session['rating_count'] > 0): ?>
                            <span class="text-warning fs-5">
                                <?php
                                $rating = round($session['avg_rating']);
                                for ($i = 1; $i <= 5; $i++) {
                                    echo ($i <= $rating) ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                }
                                ?>
                            </span>
                            <span class="text-muted"><?php echo number_format($session['avg_rating'], 1); ?> (<?php echo $session['rating_count']; ?> reviews)</span>
                        <?php else: ?>
                            <span class="text-muted">No reviews yet</span>
                        <?php endif; ?>
                    </div>
                    
                    <hr>

                    <!-- Description -->
                    <h5><i class="fas fa-info-circle"></i> About This Workshop</h5>
                    <p class="text-muted"><?php echo nl2br(htmlspecialchars($session['description'])); ?></p>
                    
                    <hr>
                    
                    <!-- Sustainability Impact -->
                    <div class="alert alert-success">
                        <h6><i class="fas fa-leaf"></i> Environmental Impact</h6>
                        <p class="mb-0"><?php echo htmlspecialchars($session['sustainability_impact']); ?></p>
                    </div>
                    
                </div>
            </div>
            
        </div>

        <!-- Booking Sidebar -->
        <div class="col-md-4">
            
            <!-- Booking Card -->
            <div class="card shadow-sm sticky-top" style="top: 20px;">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-calendar-check"></i> Session Details</h5>
                </div>
                <div class="card-body">
                    
                    <!-- Date & Time -->
                    <div class="mb-3">
                        <h6><i class="fas fa-calendar"></i> Date & Time</h6>
                        <p class="mb-0"><?php echo formatDateTime($session['event_date']); ?></p>
                    </div>
                    
                    <!-- Duration -->
                    <div class="mb-3">
                        <h6><i class="fas fa-clock"></i> Duration</h6>
                        <p class="mb-0"><?php echo $session['duration']; ?> minutes</p>
                    </div>
                    
                    <!-- Location -->
                    <div class="mb-3">
                        <h6><i class="fas fa-map-marker-alt"></i> Location</h6>
                        <p class="mb-0"><?php echo htmlspecialchars($session['location']); ?></p>
                    </div>
                    
                    <!-- Fee -->
                    <div class="mb-3">
                        <h6><i class="fas fa-euro-sign"></i> Fee</h6>
                        <h4 class="mb-0 <?php echo ($session['fee'] == 0) ? 'text-success' : 'text-primary'; ?>">
                            <?php echo ($session['fee'] == 0) ? 'FREE' : '€' . number_format($session['fee'], 2); ?>
                        </h4>
                    </div>

                    <!-- Capacity -->
                    <div class="mb-3">
                        <h6><i class="fas fa-users"></i> Availability</h6>
                        <div class="progress" style="height: 25px;">
                            <?php 
                            $capacity_percent = ($session['capacity'] > 0) ? (($session['capacity'] - $session['remaining_capacity']) / $session['capacity']) * 100 : 0;
                            $progress_color = ($session['remaining_capacity'] > 5) ? 'bg-success' : (($session['remaining_capacity'] > 0) ? 'bg-warning' : 'bg-danger');
                            ?>
                            <div class="progress-bar <?php echo $progress_color; ?>" style="width: <?php echo $capacity_percent; ?>%">
                                <?php echo $session['remaining_capacity']; ?> / <?php echo $session['capacity']; ?> spots
                            </div>
                        </div>
                    </div>
                    
                    <hr>

                    <!-- Booking Button -->
                    <?php if ($existing_booking): ?>
                        <?php if ($existing_booking['status'] === 'pending'): ?>
                            <div class="alert alert-warning mb-0">
                                <i class="fas fa-clock"></i> <strong>Pending Approval</strong><br>
                                <small>Your booking request is waiting for instructor approval.</small>
                            </div>
                        <?php elseif ($existing_booking['status'] === 'confirmed'): ?>
                            <div class="alert alert-success mb-0">
                                <i class="fas fa-check-circle"></i> <strong>Booking Confirmed!</strong><br>
                                <small>You're registered for this workshop.</small>
                            </div>
                            <a href="my_bookings.php" class="btn btn-outline-success w-100 mt-2">
                                <i class="fas fa-list"></i> View My Bookings
                            </a>
                        <?php else: ?>
                            <div class="alert alert-danger mb-0">
                                <i class="fas fa-times-circle"></i> <strong>Booking Declined</strong><br>
                                <small>The instructor declined your booking request.</small>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($session['remaining_capacity'] <= 0): ?>
                        <button class="btn btn-danger w-100" disabled>
                            <i class="fas fa-ban"></i> Session Full
                        </button>
                        <a href="browse_sessions.php" class="btn btn-outline-secondary w-100 mt-2">
                            <i class="fas fa-arrow-left"></i> Browse Other Sessions
                        </a>
                    <?php else: ?>
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            <button type="submit" class="btn btn-success btn-lg w-100">
                                <i class="fas fa-calendar-plus"></i> Book This Session
                            </button>
                        </form>
                        <small class="text-muted d-block text-center mt-2">
                            <i class="fas fa-info-circle"></i> Requires instructor approval
                        </small>
                    <?php endif; ?>
                    
                </div>
            </div>
            
        </div>
    </div>

</div>

<?php include '../includes/footer.php'; ?>