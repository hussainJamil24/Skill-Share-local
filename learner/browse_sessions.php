<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Require learner role
requireRole('learner');

$pageTitle = 'Browse Sessions';
$learner_id = $_SESSION['user_id'];

// Get filter parameters
$search = sanitize($_GET['search'] ?? '');
$category = sanitize($_GET['category'] ?? '');
$location = sanitize($_GET['location'] ?? '');
$fee_filter = sanitize($_GET['fee'] ?? '');

// Get categories for filter
try {
    $stmt = $pdo->query("SELECT skill_category FROM impact_factors ORDER BY skill_category");
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $categories = [];
}

// Get unique locations for filter
try {
    $stmt = $pdo->query("SELECT DISTINCT location FROM sessions WHERE status = 'active' ORDER BY location");
    $locations = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $locations = [];
}


// $query = "
//     SELECT 
//         s.*,
//         u.name as instructor_name,
//         COALESCE(AVG(r.rating), 0) as avg_rating,
//         COUNT(DISTINCT r.id) as rating_count,
//         COUNT(DISTINCT CASE WHEN b.status = 'confirmed' THEN b.id END) as booked_count
//     FROM sessions s
//     JOIN users u ON s.instructor_id = u.id
//     LEFT JOIN bookings b ON s.id = b.session_id
//     LEFT JOIN ratings r ON b.id = r.booking_id
//     WHERE s.status = 'active' AND s.event_date > NOW()
// ";

// Build query with filters
$query = "
    SELECT 
        s.*,
        u.name as instructor_name,
        COALESCE(AVG(r.rating), 0) as avg_rating,
        COUNT(DISTINCT r.id) as rating_count,
        COUNT(DISTINCT CASE WHEN b.status IN ('pending', 'confirmed') THEN b.id END) as total_bookings,
        (s.capacity - COUNT(DISTINCT CASE WHEN b.status IN ('pending', 'confirmed') THEN b.id END)) as actual_available_spots
    FROM sessions s
    JOIN users u ON s.instructor_id = u.id
    LEFT JOIN bookings b ON s.id = b.session_id
    LEFT JOIN ratings r ON b.id = r.booking_id
    WHERE s.status = 'active' AND s.event_date > NOW()
";

$params = [];

// Search filter
if (!empty($search)) {
    $query .= " AND (s.title LIKE ? OR s.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Category filter
if (!empty($category)) {
    $query .= " AND s.category = ?";
    $params[] = $category;
}

// Location filter
if (!empty($location)) {
    $query .= " AND s.location = ?";
    $params[] = $location;
}

// Fee filter
if ($fee_filter === 'free') {
    $query .= " AND s.fee = 0";
} elseif ($fee_filter === 'paid') {
    $query .= " AND s.fee > 0";
}

$query .= " GROUP BY s.id ORDER BY s.event_date ASC";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $sessions = $stmt->fetchAll();
} catch (PDOException $e) {
    $sessions = [];
    $error = "Failed to load sessions.";
}

include '../includes/header.php';
?>


<div class="container">
    <!-- Page Header -->
    <div class="mb-4">
        <h2><i class="fas fa-search text-success"></i> Browse Workshops</h2>
        <p class="text-muted">Discover sustainable skills workshops in your community</p>
    </div>

    <!-- Search and Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="" id="filterForm">
                <div class="row g-3">
                    
                    <!-- Search Box -->
                    <div class="col-md-12">
                        <div class="input-group input-group-lg">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                            <input type="text" class="form-control" name="search" 
                                placeholder="Search by keyword (e.g., composting, gardening)..." 
                                value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-search"></i> Search
                            </button>
                        </div>
                    </div>

                    <!-- Category Filter -->
                    <div class="col-md-4">
                        <label class="form-label"><i class="fas fa-tag"></i> Category</label>
                        <select class="form-select" name="category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat); ?>" 
                                        <?php echo ($category === $cat) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Location Filter -->
                    <div class="col-md-4">
                        <label class="form-label"><i class="fas fa-map-marker-alt"></i> Location</label>
                        <select class="form-select" name="location">
                            <option value="">All Locations</option>
                            <?php foreach ($locations as $loc): ?>
                                <option value="<?php echo htmlspecialchars($loc); ?>" 
                                        <?php echo ($location === $loc) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($loc); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Fee Filter -->
                    <div class="col-md-4">
                        <label class="form-label"><i class="fas fa-euro-sign"></i> Fee</label>
                        <select class="form-select" name="fee">
                            <option value="">All Sessions</option>
                            <option value="free" <?php echo ($fee_filter === 'free') ? 'selected' : ''; ?>>Free Only</option>
                            <option value="paid" <?php echo ($fee_filter === 'paid') ? 'selected' : ''; ?>>Paid Only</option>
                        </select>
                    </div>

                    <!-- Apply Filters Button -->
                    <div class="col-md-12">
                        <button type="submit" class="btn btn-success me-2">
                            <i class="fas fa-filter"></i> Apply Filters
                        </button>
                        <a href="browse_sessions.php" class="btn btn-outline-secondary">
                            <i class="fas fa-redo"></i> Clear All Filters
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Results Count -->
    <div class="mb-3">
        <h5>
            <?php if (!empty($search) || !empty($category) || !empty($location) || !empty($fee_filter)): ?>
                <i class="fas fa-filter"></i> Filtered Results: 
            <?php else: ?>
                <i class="fas fa-list"></i> All Available Sessions: 
            <?php endif; ?>
            <span class="badge bg-success"><?php echo count($sessions); ?></span>
        </h5>
    </div>

    <?php if (empty($sessions)): ?>
        <div class="text-center py-5">
            <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
            <h4 class="text-muted">No sessions found</h4>
            <p class="text-muted">Try adjusting your filters or search terms.</p>
            <a href="browse_sessions.php" class="btn btn-success">
                <i class="fas fa-list"></i> View All Sessions
            </a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($sessions as $session): ?>
                <?php
                // Check if learner already booked this session
                $stmt = $pdo->prepare("SELECT status FROM bookings WHERE session_id = ? AND learner_id = ?");
                $stmt->execute([$session['id'], $learner_id]);
                $booking = $stmt->fetch();
                $already_booked = $booking ? true : false;
                $booking_status = $booking['status'] ?? null;
                
                // Check capacity
                // $is_full = $session['remaining_capacity'] <= 0;
                $available_spots = $session['actual_available_spots'];
                $is_full = $available_spots <= 0;
                ?>
                
                <div class="col-md-4">
                    <div class="card session-card h-100 shadow-sm">
                        
                        <!-- Session Photo -->
                        <div class="position-relative">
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
                                class="card-img-top" 
                                alt="<?php echo htmlspecialchars($session['title']); ?>"
                                style="height: 200px; object-fit: cover;"
                                onerror="this.onerror=null; this.src='/skillshare_local/images/my_placeholder.jpg'">
                            
                            <!-- Category Badge (Top-left) -->
                            <span class="badge bg-success position-absolute top-0 start-0 m-2">
                                <?php echo htmlspecialchars($session['category']); ?>
                            </span>
                            
                            <!-- Fee Badge (Top-right) -->
                            <span class="badge <?php echo ($session['fee'] == 0) ? 'bg-success' : 'bg-primary'; ?> position-absolute top-0 end-0 m-2">
                                <?php echo ($session['fee'] == 0) ? 'FREE' : '€' . number_format($session['fee'], 2); ?>
                            </span>
                        </div>
                        
                        <div class="card-body d-flex flex-column">
                            
                            <!-- Title -->
                            <h5 class="card-title"><?php echo htmlspecialchars($session['title']); ?></h5>
                            
                            <!-- Instructor -->
                            <p class="text-muted mb-2">
                                <i class="fas fa-user"></i> <strong><?php echo htmlspecialchars($session['instructor_name']); ?></strong>
                            </p>
                            
                            <!-- Rating -->
                            <div class="mb-2">
                                <?php if ($session['rating_count'] > 0): ?>
                                    <span class="text-warning">
                                        <?php
                                        $rating = round($session['avg_rating']);
                                        for ($i = 1; $i <= 5; $i++) {
                                            echo ($i <= $rating) ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                        }
                                        ?>
                                    </span>
                                    <small class="text-muted">(<?php echo $session['rating_count']; ?> reviews)</small>
                                <?php else: ?>
                                    <span class="text-muted">
                                        <i class="far fa-star"></i><i class="far fa-star"></i><i class="far fa-star"></i><i class="far fa-star"></i><i class="far fa-star"></i>
                                    </span>
                                    <small class="text-muted">(No reviews yet)</small>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Description -->
                            <p class="card-text text-muted small">
                                <?php echo substr(htmlspecialchars($session['description']), 0, 120); ?>...
                            </p>
                            
                            <!-- Session Info -->
                            <div class="mb-2 small">
                                <div class="mb-1">
                                    <i class="fas fa-calendar text-success"></i> 
                                    <?php echo formatDateTime($session['event_date']); ?>
                                </div>
                                <div class="mb-1">
                                    <i class="fas fa-clock text-success"></i> 
                                    <?php echo $session['duration']; ?> minutes
                                </div>
                                <div class="mb-1">
                                    <i class="fas fa-map-marker-alt text-success"></i> 
                                    <?php echo htmlspecialchars($session['location']); ?>
                                </div>
                                <div>
                                    <i class="fas fa-users text-success"></i> 
                                    <!-- <?php echo $session['remaining_capacity']; ?> / <?php echo $session['capacity']; ?> spots available -->
                                    <?php echo $available_spots; ?> / <?php echo $session['capacity']; ?> spots available
                                </div>
                            </div>
                            
                            <!-- Sustainability Impact -->
                            <div class="alert alert-success py-2 px-2 mb-2 small">
                                <i class="fas fa-leaf"></i> <strong>Impact:</strong> 
                                <?php echo htmlspecialchars($session['sustainability_impact']); ?>
                            </div>
                            
                            <!-- Book Now Button -->
                            <div class="mt-auto">
                                <?php if ($already_booked): ?>
                                    <?php if ($booking_status === 'pending'): ?>
                                        <button class="btn btn-warning w-100" disabled>
                                            <i class="fas fa-clock"></i> Pending Approval
                                        </button>
                                    <?php elseif ($booking_status === 'confirmed'): ?>
                                        <button class="btn btn-success w-100" disabled>
                                            <i class="fas fa-check-circle"></i> Booked
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-secondary w-100" disabled>
                                            <i class="fas fa-times-circle"></i> Booking Declined
                                        </button>
                                    <?php endif; ?>
                                <?php elseif ($is_full): ?>
                                    <button class="btn btn-danger w-100" disabled>
                                        <i class="fas fa-ban"></i> Session Full
                                    </button>
                                <?php else: ?>
                                    <a href="book_session.php?id=<?php echo $session['id']; ?>" class="btn btn-success w-100">
                                        <i class="fas fa-calendar-plus"></i> Book Now
                                    </a>
                                <?php endif; ?>
                            </div>
                            
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
</div>

<?php include '../includes/footer.php'; ?>