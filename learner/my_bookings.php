<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Require learner role
requireRole('learner');

$pageTitle = 'My Bookings';
$learner_id = $_SESSION['user_id'];

// Get bookings with session details
try {
    $stmt = $pdo->prepare("
        SELECT 
            b.*,
            s.title,
            s.event_date,
            s.duration,
            s.location,
            s.fee,
            s.photo,
            s.status as session_status,
            u.name as instructor_name,
            u.email as instructor_email
        FROM bookings b
        JOIN sessions s ON b.session_id = s.id
        JOIN users u ON s.instructor_id = u.id
        WHERE b.learner_id = ?
        ORDER BY s.event_date DESC
    ");
    $stmt->execute([$learner_id]);
    $bookings = $stmt->fetchAll();
} catch (PDOException $e) {
    $bookings = [];
}

// Separate bookings by status
$upcoming = [];
$completed = [];
$pending = [];
$declined = [];

foreach ($bookings as $booking) {
    $is_past = strtotime($booking['event_date']) < time();
    
    if ($booking['status'] === 'pending') {
        $pending[] = $booking;
    } elseif ($booking['status'] === 'declined') {
        $declined[] = $booking;
    } elseif ($is_past) {
        $completed[] = $booking;
    } else {
        $upcoming[] = $booking;
    }
}

include '../includes/header.php';
?>

<div class="container">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="fas fa-bookmark text-success"></i> My Bookings</h2>
            <p class="text-muted">View and manage your workshop bookings</p>
        </div>
        <a href="browse_sessions.php" class="btn btn-success">
            <i class="fas fa-plus"></i> Browse More Sessions
        </a>
    </div>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-warning"><?php echo count($pending); ?></h3>
                    <p class="text-muted mb-0">Pending Approval</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-success"><?php echo count($upcoming); ?></h3>
                    <p class="text-muted mb-0">Upcoming</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-info"><?php echo count($completed); ?></h3>
                    <p class="text-muted mb-0">Completed</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-danger"><?php echo count($declined); ?></h3>
                    <p class="text-muted mb-0">Declined</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabs -->
    <ul class="nav nav-tabs mb-4" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#upcoming">
                <i class="fas fa-calendar-check"></i> Upcoming (<?php echo count($upcoming); ?>)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#pending">
                <i class="fas fa-clock"></i> Pending (<?php echo count($pending); ?>)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#completed">
                <i class="fas fa-check-circle"></i> Completed (<?php echo count($completed); ?>)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#declined">
                <i class="fas fa-times-circle"></i> Declined (<?php echo count($declined); ?>)
            </button>
        </li>
    </ul>

    <!-- Tab Content -->
    <div class="tab-content">
        
        <!-- Upcoming Tab -->
        <div class="tab-pane fade show active" id="upcoming">
            <?php if (empty($upcoming)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">No upcoming sessions</h5>
                    <a href="browse_sessions.php" class="btn btn-success mt-3">
                        <i class="fas fa-search"></i> Browse Sessions
                    </a>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($upcoming as $booking): ?>
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="row g-0">
                                    <div class="col-md-4">
                                        <?php
                                        // Determine correct photo path
                                        $photo = $booking['photo'];
                                        if (strpos($photo, '_') !== false && preg_match('/^[a-f0-9]+_\d+\./i', $photo)) {
                                            $photo_url = "/skillshare_local/uploads/" . $photo;
                                        } else {
                                            $photo_url = "/skillshare_local/images/" . $photo;
                                        }
                                        ?>
                                        <!--  <img src="/skillshare_local/uploads/<?php echo htmlspecialchars($booking['photo']); ?>"  -->
                                        <img src="<?php echo htmlspecialchars($photo_url); ?>"
                                            class="img-fluid rounded-start h-100" 
                                            style="object-fit: cover;"
                                            alt="Session"
                                            onerror="this.onerror=null; this.src='/skillshare_local/images/my_placeholder.jpg'">
                                    </div>
                                    <div class="col-md-8">
                                        <div class="card-body">
                                            <h5 class="card-title"><?php echo htmlspecialchars($booking['title']); ?></h5>
                                            <p class="text-muted mb-2">
                                                <i class="fas fa-user"></i> <?php echo htmlspecialchars($booking['instructor_name']); ?>
                                            </p>
                                            <p class="small mb-1">
                                                <i class="fas fa-calendar"></i> <?php echo formatDateTime($booking['event_date']); ?>
                                            </p>
                                            <p class="small mb-1">
                                                <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($booking['location']); ?>
                                            </p>
                                            <span class="badge bg-success">Confirmed</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Pending Tab -->
        <div class="tab-pane fade" id="pending">
            <?php if (empty($pending)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-clock fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">No pending bookings</h5>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($pending as $booking): ?>
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="row g-0">
                                    <div class="col-md-4">
                                        <?php
                                        // Determine correct photo path
                                        $photo = $booking['photo'];
                                        if (strpos($photo, '_') !== false && preg_match('/^[a-f0-9]+_\d+\./i', $photo)) {
                                            $photo_url = "/skillshare_local/uploads/" . $photo;
                                        } else {
                                            $photo_url = "/skillshare_local/images/" . $photo;
                                        }
                                        ?>
                                        <!-- <img src="/skillshare_local/uploads/<?php echo htmlspecialchars($booking['photo']); ?>"  -->
                                        <img src="<?php echo htmlspecialchars($photo_url); ?>"
                                            class="img-fluid rounded-start h-100" 
                                            style="object-fit: cover;"
                                            alt="Session"
                                            onerror="this.onerror=null; this.src='/skillshare_local/images/my_placeholder.jpg'">
                                    </div>
                                    <div class="col-md-8">
                                        <div class="card-body">
                                            <h5 class="card-title"><?php echo htmlspecialchars($booking['title']); ?></h5>
                                            <p class="text-muted mb-2">
                                                <i class="fas fa-user"></i> <?php echo htmlspecialchars($booking['instructor_name']); ?>
                                            </p>
                                            <p class="small mb-1">
                                                <i class="fas fa-calendar"></i> <?php echo formatDateTime($booking['event_date']); ?>
                                            </p>
                                            <p class="small mb-2">
                                                <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($booking['location']); ?>
                                            </p>
                                            <span class="badge bg-warning text-dark">Waiting for Approval</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Completed Tab -->
        <div class="tab-pane fade" id="completed">
            <?php if (empty($completed)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-history fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">No completed sessions</h5>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($completed as $booking): ?>
                        <?php
                        // Check if already rated
                        $stmt = $pdo->prepare("SELECT id FROM ratings WHERE booking_id = ?");
                        $stmt->execute([$booking['id']]);
                        $rated = $stmt->fetch() ? true : false;
                        ?>
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="row g-0">
                                    <div class="col-md-4">
                                        <?php
                                        // Determine correct photo path
                                        $photo = $booking['photo'];
                                        if (strpos($photo, '_') !== false && preg_match('/^[a-f0-9]+_\d+\./i', $photo)) {
                                            $photo_url = "/skillshare_local/uploads/" . $photo;
                                        } else {
                                            $photo_url = "/skillshare_local/images/" . $photo;
                                        }
                                        ?>

                                        <!-- <img src="/skillshare_local/uploads/<?php echo htmlspecialchars($booking['photo']); ?>" -->
                                        <img src="<?php echo htmlspecialchars($photo_url); ?>"
                                            class="img-fluid rounded-start h-100" 
                                            style="object-fit: cover;"
                                            alt="Session"
                                            onerror="this.onerror=null; this.src='/skillshare_local/images/my_placeholder.jpg'">
                                    </div>
                                    <div class="col-md-8">
                                        <div class="card-body">
                                            <h5 class="card-title"><?php echo htmlspecialchars($booking['title']); ?></h5>
                                            <p class="text-muted mb-2">
                                                <i class="fas fa-user"></i> <?php echo htmlspecialchars($booking['instructor_name']); ?>
                                            </p>
                                            <p class="small mb-1">
                                                <i class="fas fa-calendar"></i> <?php echo formatDateTime($booking['event_date']); ?>
                                            </p>
                                            <p class="small mb-2">
                                                <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($booking['location']); ?>
                                            </p>
                                            
                                            <?php if ($booking['attendance'] == 1): ?>
                                                <span class="badge bg-success mb-2">
                                                    <i class="fas fa-check"></i> Attended
                                                </span>
                                                <?php if (!$rated): ?>
                                                    <a href="rate_session.php?booking_id=<?php echo $booking['id']; ?>" class="btn btn-sm btn-warning w-100">
                                                        <i class="fas fa-star"></i> Rate This Session
                                                    </a>
                                                <?php else: ?>
                                                    <span class="badge bg-info">
                                                        <i class="fas fa-star"></i> Rated
                                                    </span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Completed</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Declined Tab -->
        <div class="tab-pane fade" id="declined">
            <?php if (empty($declined)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-times-circle fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">No declined bookings</h5>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($declined as $booking): ?>
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="row g-0">
                                    <div class="col-md-4">
                                        <?php
                                        // Determine correct photo path
                                        $photo = $booking['photo'];
                                        if (strpos($photo, '_') !== false && preg_match('/^[a-f0-9]+_\d+\./i', $photo)) {
                                            $photo_url = "/skillshare_local/uploads/" . $photo;
                                        } else {
                                            $photo_url = "/skillshare_local/images/" . $photo;
                                        }
                                        ?>
                                        <!-- <img src="/skillshare_local/uploads/<?php echo htmlspecialchars($booking['photo']); ?>"  -->
                                        <img src="<?php echo htmlspecialchars($photo_url); ?>"
                                            class="img-fluid rounded-start h-100 opacity-50" 
                                            style="object-fit: cover;"
                                            alt="Session"
                                            onerror="this.onerror=null; this.src='/skillshare_local/images/my_placeholder.jpg'">
                                    </div>
                                    <div class="col-md-8">
                                        <div class="card-body">
                                            <h5 class="card-title text-muted"><?php echo htmlspecialchars($booking['title']); ?></h5>
                                            <p class="text-muted mb-2">
                                                <i class="fas fa-user"></i> <?php echo htmlspecialchars($booking['instructor_name']); ?>
                                            </p>
                                            <p class="small mb-2">
                                                <i class="fas fa-calendar"></i> <?php echo formatDateTime($booking['event_date']); ?>
                                            </p>
                                            <span class="badge bg-danger">Declined by Instructor</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
    </div>

</div>

<?php include '../includes/footer.php'; ?>