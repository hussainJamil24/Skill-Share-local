<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . '_' : '';  ?> SkillShare Local</title>
    <!-- Bootstrap CSS -->
    <link href="<?php echo SITE_URL; ?>/css/bootstrap.min.css" rel="stylesheet">
    <!-- font awesome icons -->
    <link href="<?php echo SITE_URL; ?>/css/all.min.css" rel="stylesheet">
    <!-- Custom style css -->
    <link href="<?php echo SITE_URL; ?>/css/style.css" rel="stylesheet">
    <!-- google fonts  -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container">
            <a class="navbar-brand" href="/skillshare_local/index.php">
                <img src="<?php echo SITE_URL; ?>/images/logo.png" alt="SkillShare Local Logo" width="50" height="50" class="me-2">
                    SkillShare Local 
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <?php if (isLoggedIn()): ?>
                        <!-- Logged In Menu -->
                        <li class="nav-item">
                            <a class="nav-link" href="/skillshare_local/index.php">Home</a>
                        </li>
                        
                        <?php if (hasRole('instructor')): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="/skillshare_local/instructor/dashboard.php">My Dashboard</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="/skillshare_local/instructor/create_session.php">Create Session</a>
                            </li>
                        <?php elseif (hasRole('learner')): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="/skillshare_local/learner/browse_sessions.php">Browse Sessions</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="/skillshare_local/learner/my_bookings.php">My Bookings</a>
                            </li>
                        <?php elseif (hasRole('admin')): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="/skillshare_local/admin/dashboard.php">Admin Dashboard</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="/skillshare_local/admin/manage_users.php">Manage Users</a>
                            </li>
                        <?php endif; ?>
                        
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle"></i> <?php echo $_SESSION['user_name']; ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><span class="dropdown-item-text text-muted"><?php echo ucfirst($_SESSION['role']); ?></span></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="/skillshare_local/logout.php">Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <!-- Guest Menu -->
                        <li class="nav-item">
                            <a class="nav-link" href="/skillshare_local/index.php">Home</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/skillshare_local/login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/skillshare_local/register.php">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    
    <!-- Main Content -->
    <main class="py-4">

<!-- Bootstrap JS Bundle -->
<script src="<?php echo SITE_URL; ?>/js/bootstrap.bundle.min.js"></script>
<!-- font awesome all min -->
<script src="<?php echo SITE_URL; ?>/js/all.min.js"></script>
<!-- Custom js -->
<script src="<?php echo SITE_URL; ?>/js/all.min.js"></script>
</body>
</html>