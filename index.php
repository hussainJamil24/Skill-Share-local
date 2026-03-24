<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$pageTitle = 'Home';
include 'includes/header.php';
?>

<!-- Hero Section -->
<div class="hero-section">
    <div class="container">
        <h1><img src="<?php echo SITE_URL; ?>/images/logo.png" alt="SkillShare Local Logo" width="50" height="50" class="me-2"> SkillShare Local</h1>
        <p class="lead">Learn sustainable skills from your community</p>
        <p>Connect with local instructors teaching eco-friendly workshops on composting, gardening, DIY, and more!</p>
        <div class="mt-4">
            <?php if (!isLoggedIn()): ?>
                <a href="register.php" class="btn btn-light btn-lg me-2">Get Started</a>
                <a href="login.php" class="btn btn-outline-light btn-lg">Login</a>
            <?php else: ?>
                <?php if (hasRole('learner')): ?>
                    <a href="learner/browse_sessions.php" class="btn btn-light btn-lg">Browse Workshops</a>
                <?php elseif (hasRole('instructor')): ?>
                    <a href="instructor/create_session.php" class="btn btn-light btn-lg">Create Workshop</a>
                <?php else: ?>
                    <a href="admin/dashboard.php" class="btn btn-light btn-lg">Admin Dashboard</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Features Section -->
<div class="container my-5">
    <div class="row text-center mb-5">
        <div class="col-md-12">
            <h2>Why SkillShare Local?</h2>
            <p class="text-muted">Building sustainable communities through shared knowledge</p>
        </div>
    </div>
    
    <div class="row g-4">
        <!-- Feature 1 -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <div class="impact-icon mb-3">
                        <i class="fa-solid fa-people-group"></i>
                    </div>
                    <h5 class="card-title">Community Learning</h5>
                    <p class="card-text">Connect with passionate instructors in your local area who want to share their sustainable living skills.</p>
                </div>
            </div>
        </div>
        
        <!-- Feature 2 -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <div class="impact-icon mb-3">
                        <i class="fa-solid fa-leaf"></i>
                    </div>
                    <h5 class="card-title">Environmental Impact</h5>
                    <p class="card-text">Every workshop contributes to sustainability. Track your collective CO₂ savings and waste reduction.</p>
                </div>
            </div>
        </div>
        
        <!-- Feature 3 -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <div class="impact-icon mb-3">
                        <i class="fa-solid fa-book"></i>
                    </div>
                    <h5 class="card-title">Diverse Topics</h5>
                    <p class="card-text">From composting to solar basics, learn practical skills that make a difference in your daily life.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Impact Stats Section -->
<?php
try {
    // Get total sessions
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM sessions WHERE status = 'completed'");
    $totalSessions = $stmt->fetch()['total'];
    
    // Get total learners trained
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM bookings WHERE attendance = TRUE");
    $totalLearners = $stmt->fetch()['total'];
    
    // Get total CO2 saved
    $stmt = $pdo->query("
        SELECT SUM(CASE WHEN b.attendance = TRUE THEN 1 ELSE 0 END) * i.co2_saved_per_participant_kg as total_co2
        FROM bookings b
        JOIN sessions s ON b.session_id = s.id
        JOIN impact_factors i ON s.category = i.skill_category
        WHERE b.attendance = TRUE
    ");
    $totalCO2 = $stmt->fetch()['total_co2'] ?? 0;
} catch (PDOException $e) {
    $totalSessions = 0;
    $totalLearners = 0;
    $totalCO2 = 0;
}
?>

<div class="impact-section container my-5">
    <div class="row text-center">
        <div class="col-md-12 mb-4">
            <h2>Our Collective Impact</h2>
            <p class="text-muted">Together, we're making a difference</p>
        </div>
    </div>
    <div class="row text-center">
        <div class="col-md-4">
            <div class="display-4 fw-bold text-success"><?php echo $totalSessions; ?></div>
            <p class="text-muted">Workshops Completed</p>
        </div>
        <div class="col-md-4">
            <div class="display-4 fw-bold text-success"><?php echo $totalLearners; ?></div>
            <p class="text-muted">Learners Trained</p>
        </div>
        <div class="col-md-4">
            <div class="display-4 fw-bold text-success"><?php echo number_format($totalCO2); ?> kg</div>
            <p class="text-muted">CO₂ Saved</p>
        </div>
    </div>
</div>

<!-- Call to Action -->
<?php if (!isLoggedIn()): ?>
<div class="container my-5 text-center">
    <div class="row">
        <div class="col-md-8 offset-md-2">
            <h3>Ready to Make a Difference?</h3>
            <p class="text-muted mb-4">Join our community of learners and instructors committed to sustainable living</p>
            <a href="register.php" class="btn btn-success btn-lg">Register Now</a>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>