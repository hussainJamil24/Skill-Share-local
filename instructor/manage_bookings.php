<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Set timezone to match  location 
date_default_timezone_set('Europe/Nicosia');

// Require instructor role
requireRole('instructor');

$pageTitle = 'Manage Bookings';
$instructor_id = $_SESSION['user_id'];
$success = '';
$errors = [];

// Handle booking actions (Accept, Decline, Mark Attendance)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $booking_id = (int)($_POST['booking_id'] ?? 0);
        $action = $_POST['action'] ?? '';
        
        // Verify booking belongs to instructor's session
        $stmt = $pdo->prepare("
            SELECT b.*, s.instructor_id, s.remaining_capacity, s.status as session_status, s.event_date
            FROM bookings b
            JOIN sessions s ON b.session_id = s.id
            WHERE b.id = ? AND s.instructor_id = ?
        ");
        $stmt->execute([$booking_id, $instructor_id]);
        $booking = $stmt->fetch();
        
        if (!$booking) {
            $errors[] = 'Booking not found or access denied.';
        } else {
            
            try {
                
                if ($action === 'accept' && $booking['status'] === 'pending') {
                    
                    // Check if there's capacity
                    if ($booking['remaining_capacity'] <= 0) {
                        $errors[] = 'Session is at full capacity.';
                    } else {
                        // Accept booking
                        $stmt = $pdo->prepare("UPDATE bookings SET status = 'confirmed' WHERE id = ?");
                        $stmt->execute([$booking_id]);
                        
                        // Update remaining capacity
                        $stmt = $pdo->prepare("UPDATE sessions SET remaining_capacity = remaining_capacity - 1 WHERE id = ?");
                        $stmt->execute([$booking['session_id']]);
                        
                        $success = 'Booking accepted successfully!';
                    }
                    
                } elseif ($action === 'decline' && $booking['status'] === 'pending') {
                    
                    // Decline booking
                    $stmt = $pdo->prepare("UPDATE bookings SET status = 'declined' WHERE id = ?");
                    $stmt->execute([$booking_id]);
                    
                    $success = 'Booking declined.';
                    
                } elseif ($action === 'mark_attended' && $booking['status'] === 'confirmed') {
                    
                    // Check if session is completed
                    if (strtotime($booking['event_date']) > time()) {
                        $errors[] = 'Cannot mark attendance for future sessions.';
                    } else {
                        // Mark as attended
                        $stmt = $pdo->prepare("UPDATE bookings SET attendance = TRUE WHERE id = ?");
                        $stmt->execute([$booking_id]);
                        
                        $success = 'Attendance marked successfully!';
                    }
                    
                } elseif ($action === 'mark_absent' && $booking['status'] === 'confirmed') {
                    
                    // Mark as absent
                    $stmt = $pdo->prepare("UPDATE bookings SET attendance = FALSE WHERE id = ?");
                    $stmt->execute([$booking_id]);
                    
                    $success = 'Marked as absent.';
                    
                } else {
                    $errors[] = 'Invalid action or booking status.';
                }
                
            } catch (PDOException $e) {
                $errors[] = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Get filter parameters
$filter_session = (int)($_GET['session_id'] ?? 0);
$filter_status = $_GET['status'] ?? 'all';

// Get instructor's sessions for filter dropdown
try {
    $stmt = $pdo->prepare("
        SELECT id, title, event_date, status 
        FROM sessions 
        WHERE instructor_id = ? 
        ORDER BY event_date DESC
    ");
    $stmt->execute([$instructor_id]);
    $sessions = $stmt->fetchAll();
} catch (PDOException $e) {
    $sessions = [];
}

// Build query with filters
$query = "
    SELECT 
        b.*,
        s.title as session_title,
        s.event_date,
        s.location,
        s.status as session_status,
        u.name as learner_name,
        u.email as learner_email
    FROM bookings b
    JOIN sessions s ON b.session_id = s.id
    JOIN users u ON b.learner_id = u.id
    WHERE s.instructor_id = ?
";

$params = [$instructor_id];

if ($filter_session > 0) {
    $query .= " AND s.id = ?";
    $params[] = $filter_session;
}

if ($filter_status !== 'all') {
    $query .= " AND b.status = ?";
    $params[] = $filter_status;
}

$query .= " ORDER BY b.booking_date DESC";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $bookings = $stmt->fetchAll();
} catch (PDOException $e) {
    $bookings = [];
    $errors[] = 'Failed to load bookings.';
}

// Get statistics
try {
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(CASE WHEN b.status = 'pending' THEN 1 END) as pending_count,
            COUNT(CASE WHEN b.status = 'confirmed' THEN 1 END) as confirmed_count,
            COUNT(CASE WHEN b.status = 'declined' THEN 1 END) as declined_count,
            COUNT(CASE WHEN b.attendance = TRUE THEN 1 END) as attended_count
        FROM bookings b
        JOIN sessions s ON b.session_id = s.id
        WHERE s.instructor_id = ?
    ");
    $stmt->execute([$instructor_id]);
    $stats = $stmt->fetch();
} catch (PDOException $e) {
    $stats = ['pending_count' => 0, 'confirmed_count' => 0, 'declined_count' => 0, 'attended_count' => 0];
}

$csrf_token = generateCSRFToken();

include '../includes/header.php';
?>

<div class="container">
    
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="fas fa-tasks text-warning"></i> Manage Bookings</h2>
            <p class="text-muted">Accept or decline booking requests from learners</p>
        </div>
        <a href="dashboard.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>
    
    <!-- Success/Error Messages -->
    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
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
    
    <!-- Statistics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-warning"><?php echo $stats['pending_count']; ?></h3>
                    <p class="text-muted mb-0">Pending Requests</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-success"><?php echo $stats['confirmed_count']; ?></h3>
                    <p class="text-muted mb-0">Confirmed</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-danger"><?php echo $stats['declined_count']; ?></h3>
                    <p class="text-muted mb-0">Declined</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-info"><?php echo $stats['attended_count']; ?></h3>
                    <p class="text-muted mb-0">Attended</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-5">
                    <label for="session_id" class="form-label"><i class="fas fa-filter"></i> Filter by Session</label>
                    <select class="form-select" id="session_id" name="session_id" onchange="this.form.submit()">
                        <option value="0">All Sessions</option>
                        <?php foreach ($sessions as $session): ?>
                            <option value="<?php echo $session['id']; ?>" <?php echo ($filter_session == $session['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($session['title']); ?> 
                                (<?php echo date('M j, Y', strtotime($session['event_date'])); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-4">
                    <label for="status" class="form-label"><i class="fas fa-filter"></i> Filter by Status</label>
                    <select class="form-select" id="status" name="status" onchange="this.form.submit()">
                        <option value="all" <?php echo ($filter_status === 'all') ? 'selected' : ''; ?>>All Statuses</option>
                        <option value="pending" <?php echo ($filter_status === 'pending') ? 'selected' : ''; ?>>Pending</option>
                        <option value="confirmed" <?php echo ($filter_status === 'confirmed') ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="declined" <?php echo ($filter_status === 'declined') ? 'selected' : ''; ?>>Declined</option>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">&nbsp;</label>
                    <a href="manage_bookings.php" class="btn btn-secondary w-100">
                        <i class="fas fa-redo"></i> Clear Filters
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Bookings List -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-list"></i> Booking Requests (<?php echo count($bookings); ?>)</h5>
        </div>
        <div class="card-body">
            
            <?php if (empty($bookings)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">No bookings found</h5>
                    <p class="text-muted">Bookings will appear here once learners start booking your sessions.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Session</th>
                                <th>Learner</th>
                                <th>Booked On</th>
                                <th>Status</th>
                                <th>Attendance</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $booking): ?>
                                <tr>
                                    <!-- Session Info -->
                                    <td>
                                        <strong><?php echo htmlspecialchars($booking['session_title']); ?></strong><br>
                                        <small class="text-muted">
                                            <i class="fas fa-calendar"></i> <?php echo formatDateTime($booking['event_date']); ?><br>
                                            <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($booking['location']); ?>
                                        </small>
                                    </td>
                                    
                                    <!-- Learner Info -->
                                    <td>
                                        <strong><?php echo htmlspecialchars($booking['learner_name']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($booking['learner_email']); ?></small>
                                    </td>
                                    
                                    <!-- Booking Date -->
                                    <td>
                                        <small><?php echo formatDate($booking['booking_date']); ?></small>
                                    </td>
                                    
                                    <!-- Status Badge -->
                                    <td>
                                        <?php
                                        $statusClass = match($booking['status']) {
                                            'pending' => 'bg-warning text-dark',
                                            'confirmed' => 'bg-success',
                                            'declined' => 'bg-danger',
                                            default => 'bg-secondary'
                                        };
                                        ?>
                                        <span class="badge <?php echo $statusClass; ?>">
                                            <?php echo ucfirst($booking['status']); ?>
                                        </span>
                                    </td>
                                    
                                    <!-- Attendance Status -->
                                    <td>
                                        <?php
                                        // $session_completed = strtotime($booking['event_date']) < time();

                                        // Check if session is completed using DateTime for better timezone handling
                                        $event_datetime = new DateTime($booking['event_date']);
                                        $current_datetime = new DateTime();
                                        $session_completed = ($event_datetime <= $current_datetime);
                                        
                                        if ($booking['attendance'] === 1) {
                                            echo '<span class="badge bg-success"><i class="fas fa-check"></i> Attended</span>';
                                        } elseif ($booking['attendance'] === 0) {
                                            echo '<span class="badge bg-danger"><i class="fas fa-times"></i> Absent</span>';
                                        } elseif ($session_completed && $booking['status'] === 'confirmed') {
                                            echo '<span class="badge bg-secondary">Not Marked</span>';
                                        } else {
                                            echo '<span class="text-muted">-</span>';
                                        }
                                        ?>
                                    </td>
                                    
                                    <!-- Actions -->
                                    <td>
                                        <?php 
                                        // $session_completed = strtotime($booking['event_date']) < time();

                                        // Check if session is completed using DateTime for better timezone handling
                                        $event_datetime = new DateTime($booking['event_date']);
                                        $current_datetime = new DateTime();
                                        $session_completed = ($event_datetime <= $current_datetime);
                                        ?>
                                        
                                        <?php if ($booking['status'] === 'pending'): ?>
                                            <!-- Accept/Decline buttons for pending -->
                                            <form method="POST" action="" style="display: inline;" class="me-1">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                <input type="hidden" name="action" value="accept">
                                                <button type="submit" class="btn btn-sm btn-success" title="Accept">
                                                    <i class="fas fa-check"></i> Accept
                                                </button>
                                            </form>
                                            
                                            <form method="POST" action="" style="display: inline;">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                <input type="hidden" name="action" value="decline">
                                                <button type="submit" class="btn btn-sm btn-danger" title="Decline">
                                                    <i class="fas fa-times"></i> Decline
                                                </button>
                                            </form>
                                            
                                        <?php elseif ($booking['status'] === 'confirmed'): ?>
                                            
                                            <?php if ($session_completed): ?>
                                                <!-- Show attendance buttons for completed sessions -->
                                                <div class="btn-group-sm" role="group">
                                                    <?php
                                                    // Convert attendance to integer for comparison
                                                    $attendance = ($booking['attendance'] !== null) ? (int)$booking['attendance'] : null;
                                                    ?>
                                                    <form method="POST" action="" style="display: inline;" class="me-1">
                                                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                                        <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                        <input type="hidden" name="action" value="mark_attended">
                                                        <button type="submit" class="btn btn-sm btn-success" title="Mark Attended">
                                                            <i class="fas fa-user-check"></i> Attended
                                                        </button>
                                                    </form>

                                                    <form method="POST" action="" style="display: inline;">
                                                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                                        <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                        <input type="hidden" name="action" value="mark_absent">
                                                        <button type="submit" class="btn btn-sm btn-warning" title="Mark Absent">
                                                            <i class="fas fa-user-times"></i> Absent
                                                        </button>
                                                    </form>
                                                </div>
                                            <?php else: ?>
                                                <!-- Future confirmed booking -->
                                                <span class="text-success"><i class="fas fa-check-circle"></i> Confirmed</span>
                                            <?php endif; ?>
                                            
                                        <?php elseif ($booking['status'] === 'declined'): ?>
                                            <span class="text-muted">Declined</span>
                                        <?php else: ?>
                                            <span class="text-muted">No actions</span>
                                        <?php endif; ?>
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

<?php include '../includes/footer.php'; ?>