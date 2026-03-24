<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Require admin role
requireRole('admin');

$pageTitle = 'Admin Dashboard';

// Get overall statistics
try {
    // Total users by role
    $stmt = $pdo->query("
        SELECT role, COUNT(*) as count 
        FROM users 
        GROUP BY role
    ");
    $user_stats = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    $total_users = array_sum($user_stats);
    $total_instructors = $user_stats['instructor'] ?? 0;
    $total_learners = $user_stats['learner'] ?? 0;
    $total_admins = $user_stats['admin'] ?? 0;
    
    // Total sessions
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM sessions");
    $total_sessions = $stmt->fetch()['count'];
    
    // Active sessions
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM sessions WHERE status = 'active' AND event_date > NOW()");
    $active_sessions = $stmt->fetch()['count'];
    
    // Completed sessions
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM sessions WHERE status = 'completed' OR event_date < NOW()");
    $completed_sessions = $stmt->fetch()['count'];
    
    // Total learners trained (with attendance)
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM bookings WHERE attendance = TRUE");
    $learners_trained = $stmt->fetch()['count'];
    
    // Total CO2 saved
    $stmt = $pdo->query("
        SELECT SUM(
            CASE WHEN b.attendance = TRUE THEN i.co2_saved_per_participant_kg ELSE 0 END
        ) as total_co2
        FROM bookings b
        JOIN sessions s ON b.session_id = s.id
        JOIN impact_factors i ON s.category = i.skill_category
    ");
    $total_co2_saved = $stmt->fetch()['total_co2'] ?? 0;
    
    // Sessions by category
    $stmt = $pdo->query("
        SELECT s.category, COUNT(*) as session_count,
            SUM(CASE WHEN b.attendance = TRUE THEN 1 ELSE 0 END) as participants,
            SUM(CASE WHEN b.attendance = TRUE THEN i.co2_saved_per_participant_kg ELSE 0 END) as co2_saved
        FROM sessions s
        LEFT JOIN bookings b ON s.id = b.session_id
        LEFT JOIN impact_factors i ON s.category = i.skill_category
        GROUP BY s.category
        ORDER BY session_count DESC
    ");
    $category_stats = $stmt->fetchAll();
    
    // Recent activities
    $stmt = $pdo->query("
        SELECT 
            s.title,
            s.event_date,
            s.status,
            u.name as instructor_name,
            COUNT(b.id) as booking_count
        FROM sessions s
        JOIN users u ON s.instructor_id = u.id
        LEFT JOIN bookings b ON s.id = b.session_id AND b.status = 'confirmed'
        GROUP BY s.id
        ORDER BY s.created_at DESC
        LIMIT 5
    ");
    $recent_sessions = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}

include '../includes/header.php';
?>

<div class="container">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="fas fa-tachometer-alt text-danger"></i> Admin Dashboard</h2>
            <p class="text-muted">Platform overview and management</p>
        </div>
        <a href="manage_users.php" class="btn btn-danger">
            <i class="fas fa-users-cog"></i> Manage Users
        </a>
    </div>

    <!-- Main Statistics Cards -->
    <div class="row g-4 mb-4">
        
        <!-- Total Users -->
        <div class="col-md-3">
            <div class="card stats-card border-primary">
                <div class="card-body text-center">
                    <i class="fas fa-users fa-3x text-primary mb-2"></i>
                    <h2 class="display-4 text-primary mb-0"><?php echo $total_users; ?></h2>
                    <p class="text-muted mb-0">Total Users</p>
                    <small class="text-muted">
                        <?php echo $total_instructors; ?> instructors, 
                        <?php echo $total_learners; ?> learners
                    </small>
                </div>
            </div>
        </div>

        <!-- Total Sessions -->
        <div class="col-md-3">
            <div class="card stats-card border-success">
                <div class="card-body text-center">
                    <i class="fas fa-calendar-alt fa-3x text-success mb-2"></i>
                    <h2 class="display-4 text-success mb-0"><?php echo $completed_sessions; ?></h2>
                    <p class="text-muted mb-0">Sessions Held</p>
                    <small class="text-muted">
                        <?php echo $active_sessions; ?> active
                    </small>
                </div>
            </div>
        </div>

        <!-- Learners Trained -->
        <div class="col-md-3">
            <div class="card stats-card border-info">
                <div class="card-body text-center">
                    <i class="fas fa-user-graduate fa-3x text-info mb-2"></i>
                    <h2 class="display-4 text-info mb-0"><?php echo $learners_trained; ?></h2>
                    <p class="text-muted mb-0">Learners Trained</p>
                    <small class="text-muted">
                        With attendance
                    </small>
                </div>
            </div>
        </div>

        <!-- CO2 Saved -->
        <div class="col-md-3">
            <div class="card stats-card border-warning">
                <div class="card-body text-center">
                    <i class="fas fa-leaf fa-3x text-warning mb-2"></i>
                    <h2 class="display-4 text-warning mb-0"><?php echo number_format($total_co2_saved); ?></h2>
                    <p class="text-muted mb-0">kg CO₂ Saved</p>
                    <small class="text-muted">
                        ≈ <?php echo number_format($total_co2_saved / 1000, 2); ?> tons
                    </small>
                </div>
            </div>
        </div>
        
    </div>

    <!-- Impact by Category -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-chart-bar"></i> Impact Statistics by Category</h5>
                </div>
                <div class="card-body">
                    
                    <?php if (empty($category_stats)): ?>
                        <p class="text-muted text-center">No data available yet.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Category</th>
                                        <th class="text-center">Sessions</th>
                                        <th class="text-center">Participants</th>
                                        <th class="text-center">CO₂ Saved (kg)</th>
                                        <th>Impact Progress</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($category_stats as $stat): ?>
                                        <?php
                                        $max_co2 = max(array_column($category_stats, 'co2_saved'));
                                        $progress_percent = $max_co2 > 0 ? ($stat['co2_saved'] / $max_co2) * 100 : 0;
                                        ?>
                                        <tr>
                                            <td>
                                                <span class="badge bg-success"><?php echo htmlspecialchars($stat['category']); ?></span>
                                            </td>
                                            <td class="text-center">
                                                <strong><?php echo $stat['session_count']; ?></strong>
                                            </td>
                                            <td class="text-center">
                                                <strong><?php echo $stat['participants']; ?></strong>
                                            </td>
                                            <td class="text-center">
                                                <strong class="text-success"><?php echo number_format($stat['co2_saved']); ?> kg</strong>
                                            </td>
                                            <td>
                                                <div class="progress" style="height: 25px;">
                                                    <div class="progress-bar bg-success" 
                                                        style="width: <?php echo $progress_percent; ?>%">
                                                        <?php echo number_format($progress_percent, 1); ?>%
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="table-active">
                                        <th>Total</th>
                                        <th class="text-center"><?php echo array_sum(array_column($category_stats, 'session_count')); ?></th>
                                        <th class="text-center"><?php echo array_sum(array_column($category_stats, 'participants')); ?></th>
                                        <th class="text-center text-success">
                                            <?php echo number_format(array_sum(array_column($category_stats, 'co2_saved'))); ?> kg
                                        </th>
                                        <th></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <!-- Chart Visualization -->
                        <div class="mt-4">
                            <canvas id="categoryChart" height="80"></canvas>
                        </div>
                    <?php endif; ?>
                    
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Sessions -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-clock"></i> Recent Sessions</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_sessions)): ?>
                        <p class="text-muted text-center">No sessions yet.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Session Title</th>
                                        <th>Instructor</th>
                                        <th>Date</th>
                                        <th>Bookings</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_sessions as $session): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($session['title']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($session['instructor_name']); ?></td>
                                            <td><?php echo formatDateTime($session['event_date']); ?></td>
                                            <td>
                                                <span class="badge bg-info"><?php echo $session['booking_count']; ?> bookings</span>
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

    <!-- Sustainability Impact Summary -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="impact-section">
                <div class="text-center">
                    <h3><i class="fas fa-globe-americas text-success"></i> Environmental Impact Overview</h3>
                    <p class="lead">Contributing to UN Sustainable Development Goals</p>
                </div>
                <div class="row text-center mt-4">
                    <div class="col-md-6">
                        <div class="card border-0">
                            <div class="card-body">
                                <h4><i class="fas fa-graduation-cap text-primary"></i> SDG 4: Quality Education</h4>
                                <p class="mb-0">
                                    <strong><?php echo $learners_trained; ?> learners</strong> trained in sustainable practices
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card border-0">
                            <div class="card-body">
                                <h4><i class="fas fa-recycle text-success"></i> SDG 12: Responsible Consumption</h4>
                                <p class="mb-0">
                                    <strong><?php echo number_format($total_co2_saved); ?> kg CO₂</strong> saved through sustainable workshops
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js for visualization -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Category Impact Chart
const ctx = document.getElementById('categoryChart');
if (ctx) {
    const chartData = <?php echo json_encode($category_stats); ?>;
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: chartData.map(item => item.category),
            datasets: [
                {
                    label: 'Sessions',
                    data: chartData.map(item => item.session_count),
                    backgroundColor: 'rgba(54, 162, 235, 0.5)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                },
                {
                    label: 'Participants',
                    data: chartData.map(item => item.participants),
                    backgroundColor: 'rgba(75, 192, 192, 0.5)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 1
                },
                {
                    label: 'CO₂ Saved (kg)',
                    data: chartData.map(item => item.co2_saved),
                    backgroundColor: 'rgba(25, 135, 84, 0.5)',
                    borderColor: 'rgba(25, 135, 84, 1)',
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            scales: {
                y: {
                    beginAtZero: true
                }
            },
            plugins: {
                title: {
                    display: true,
                    text: 'Impact by Category - Sessions, Participants & CO₂ Saved'
                },
                legend: {
                    display: true,
                    position: 'top'
                }
            }
        }
    });
}
</script>

<?php include '../includes/footer.php'; ?>