<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Require instructor role
requireRole('instructor');

$pageTitle = 'Instructor Dashboard';
$instructor_id = $_SESSION['user_id'];

// Get instructor statistics
try {
    // Total sessions created
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM sessions WHERE instructor_id = ?");
    $stmt->execute([$instructor_id]);
    $total_sessions = $stmt->fetch()['total'];
    
    // Active sessions
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM sessions WHERE instructor_id = ? AND status = 'active'");
    $stmt->execute([$instructor_id]);
    $active_sessions = $stmt->fetch()['total'];
    
    // Total bookings
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM bookings b
        JOIN sessions s ON b.session_id = s.id
        WHERE s.instructor_id = ? AND b.status = 'confirmed'
    ");
    $stmt->execute([$instructor_id]);
    $total_bookings = $stmt->fetch()['total'];
    
    // Learners trained (with attendance)
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM bookings b
        JOIN sessions s ON b.session_id = s.id
        WHERE s.instructor_id = ? AND b.attendance = TRUE
    ");
    $stmt->execute([$instructor_id]);
    $learners_trained = $stmt->fetch()['total'];
    
    // Get instructor's sessions
    $stmt = $pdo->prepare("
        SELECT s.*, 
            COUNT(DISTINCT b.id) as booking_count,
            COUNT(DISTINCT CASE WHEN b.status = 'pending' THEN b.id END) as pending_count,
            COALESCE(AVG(r.rating), 0) as avg_rating
        FROM sessions s
        LEFT JOIN bookings b ON s.id = b.session_id
        LEFT JOIN ratings r ON b.id = r.booking_id
        WHERE s.instructor_id = ?
        GROUP BY s.id
        ORDER BY s.created_at DESC
    ");
    $stmt->execute([$instructor_id]);
    $sessions = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}

include '../includes/header.php';
?>

<div class="container">
    <!-- Welcome Header -->
    <div class="row mb-4">
        <div class="col-md-12">
            <h1><i class="fas fa-chalkboard-teacher text-success"></i> Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h1>
            <p class="text-muted">Manage your workshops and connect with learners</p>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row g-4 mb-4">
        <!-- Total Sessions -->
        <div class="col-md-3">
            <div class="card stats-card h-100">
                <div class="card-body text-center">
                    <div class="text-success mb-2">
                        <i class="fas fa-clipboard-list fa-3x"></i>
                    </div>
                    <h3 class="display-4 mb-0"><?php echo $total_sessions; ?></h3>
                    <p class="text-muted mb-0">Total Sessions</p>
                </div>
            </div>
        </div>

        <!-- Active Sessions -->
        <div class="col-md-3">
            <div class="card stats-card h-100">
                <div class="card-body text-center">
                    <div class="text-primary mb-2">
                        <i class="fas fa-calendar-check fa-3x"></i>
                    </div>
                    <h3 class="display-4 mb-0"><?php echo $active_sessions; ?></h3>
                    <p class="text-muted mb-0">Active Sessions</p>
                </div>
            </div>
        </div>

        <!-- Total Bookings -->
        <div class="col-md-3">
            <div class="card stats-card h-100">
                <div class="card-body text-center">
                    <div class="text-warning mb-2">
                        <i class="fas fa-bookmark fa-3x"></i>
                    </div>
                    <h3 class="display-4 mb-0"><?php echo $total_bookings; ?></h3>
                    <p class="text-muted mb-0">Total Bookings</p>
                </div>
            </div>
        </div>

        <!-- Learners Trained -->
        <div class="col-md-3">
            <div class="card stats-card h-100">
                <div class="card-body text-center">
                    <div class="text-info mb-2">
                        <i class="fas fa-user-graduate fa-3x"></i>
                    </div>
                    <h3 class="display-4 mb-0"><?php echo $learners_trained; ?></h3>
                    <p class="text-muted mb-0">Learners Trained</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="fas fa-bolt"></i> Quick Actions</h5>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="create_session.php" class="btn btn-success">
                            <i class="fas fa-plus-circle"></i> Create New Session
                        </a>
                        <a href="manage_bookings.php" class="btn btn-warning">
                            <i class="fas fa-tasks"></i> Manage Bookings
                            <?php if ($pending_count = array_sum(array_column($sessions, 'pending_count'))): ?>
                                <span class="badge bg-danger"><?php echo $pending_count; ?></span>
                            <?php endif; ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- My Sessions -->
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-list"></i> My Sessions</h5>
                    <a href="create_session.php" class="btn btn-sm btn-success">
                        <i class="fas fa-plus"></i> New Session
                    </a>
                </div>
                <div class="card-body">
                    <?php if (empty($sessions)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                            <h5 class="text-muted">No sessions yet</h5>
                            <p class="text-muted">Create your first workshop to get started!</p>
                            <a href="create_session.php" class="btn btn-success">
                                <i class="fas fa-plus-circle"></i> Create Session
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Session</th>
                                        <th>Category</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>Bookings</th>
                                        <th>Rating</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($sessions as $session): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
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
                                                    
                                                    <img  src="<?php echo htmlspecialchars($photo_url); ?>" 
                                                        alt="Session" 
                                                        class="rounded me-2"
                                                        style="width: 60px; height: 40px; object-fit: cover;"
                                                        onerror="this.onerror=null; this.src='/skillshare_local/images/my_placeholder.jpg'">
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($session['title']); ?></strong><br>
                                                        <small class="text-muted">
                                                            <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($session['location']); ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-success"><?php echo htmlspecialchars($session['category']); ?></span>
                                            </td>
                                            <td>
                                                <small>
                                                    <i class="fas fa-calendar"></i> 
                                                    <?php echo formatDateTime($session['event_date']); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <?php
                                                $statusClass = match($session['status']) {
                                                    'active' => 'bg-success',
                                                    'completed' => 'bg-secondary',
                                                    'cancelled' => 'bg-danger',
                                                    default => 'bg-secondary'
                                                };
                                                ?>
                                                <span class="badge <?php echo $statusClass; ?>">
                                                    <?php echo ucfirst($session['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <i class="fas fa-users"></i> 
                                                <?php echo $session['booking_count']; ?> / <?php echo $session['capacity']; ?>
                                                <?php if ($session['pending_count'] > 0): ?>
                                                    <span class="badge bg-warning text-dark"><?php echo $session['pending_count']; ?> pending</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($session['avg_rating'] > 0): ?>
                                                    <span class="text-warning">
                                                        <i class="fas fa-star"></i> 
                                                        <?php echo number_format($session['avg_rating'], 1); ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">No ratings</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="edit_session.php?id=<?php echo $session['id']; ?>" 
                                                        class="btn btn-outline-primary" 
                                                        title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="manage_bookings.php?session_id=<?php echo $session['id']; ?>" 
                                                        class="btn btn-outline-info" 
                                                        title="Manage Bookings">
                                                        <i class="fas fa-tasks"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>